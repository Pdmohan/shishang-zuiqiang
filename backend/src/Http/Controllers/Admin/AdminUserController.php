<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\AuditStore;
use App\Services\CommunityStore;
use App\Services\FavoriteStore;
use App\Services\MenuPlanStore;
use App\Services\UserNameTaken;
use App\Services\UserNotFound;
use App\Services\UserStore;
use App\Support\AdminGuard;
use App\Support\LocalLogger;
use App\Support\SessionInspector;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台账号管理。
 *
 * 两个硬规则：不能取消自己的管理权限，不能删掉/降级最后一个管理员，
 * 否则后台就没人能进了。
 */
final class AdminUserController
{
    private LocalLogger $logger;

    private AuditStore $audit;

    /** @var array<string, mixed> */
    private array $user;

    public function __construct()
    {
        $this->user = AdminGuard::requireUser();
        $this->audit = new AuditStore();
        $this->logger = new LocalLogger(dirname(__DIR__, 4) . '/storage');
    }

    public function index(Request $request, ResponseInterface $response): ResponseInterface
    {
        $store = new UserStore();
        $favoriteStore = new FavoriteStore();
        $menuStore = new MenuPlanStore();
        $sessionsDirectory = dirname(__DIR__, 4) . '/storage/sessions';
        $summary = SessionInspector::summary($sessionsDirectory, 30);
        $onlineIds = $summary['onlineUserIds'];
        $keyword = Input::query($request, 'keyword');
        $list = [];

        foreach ($store->listAll() as $account) {
            $isOnline = in_array($account['id'], $onlineIds, true);

            if ($keyword !== '') {
                $haystack = $account['username'] . ' ' . $account['displayName'];
                $matched = stripos($haystack, $keyword) !== false;
                $byState = ($keyword === '在线' && $isOnline) || ($keyword === '离线' && !$isOnline);

                if (!$matched && !$byState) {
                    continue;
                }
            }

            $list[] = [
                'id' => $account['id'],
                'username' => $account['username'],
                'displayName' => $account['displayName'],
                // 后台显示的是「实际生效的权限」：名单模式下列表里的人也算管理员。
                'role' => AdminGuard::isAdmin($account) ? 'admin' : 'user',
                'createdAt' => $account['createdAt'],
                'avatarEmoji' => $account['avatarEmoji'] ?? '食',
                'avatarColor' => $account['avatarColor'] ?? 'sage',
                'bio' => $account['bio'] ?? '',
                'preferences' => $account['preferences'] ?? ['taste' => '', 'maxTime' => null],
                'online' => $isOnline,
                'lastSeenAt' => SessionInspector::lastSeen($sessionsDirectory, $account['id']),
                'favorites' => $favoriteStore->countFor($account['id']),
                'menus' => $menuStore->countFor($account['id']),
                'isSelf' => $account['id'] === $this->user['id'],
            ];
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $list,
            'summary' => [
                'total' => count($store->listAll()),
                'online' => $summary['activeUsers'],
                'sessions' => $summary['sessions'],
                'admins' => $store->countAdmins(),
                // 名单模式下角色由环境变量决定，界面上要说明清楚，避免误会。
                'roleSource' => AdminGuard::hasConfiguredWhitelist() ? 'whitelist' : 'role',
            ],
        ]);
    }

    public function save(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['displayName'] ?? ''));
        $password = isset($input['password']) ? (string) $input['password'] : '';
        $role = strtolower(trim((string) ($input['role'] ?? '')));
        $errors = [];

        if ($role !== '' && !in_array($role, ['admin', 'user'], true)) {
            $errors['role'] = '角色只能是管理员或普通用户。';
        }

        if ($id === '') {
            if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $username)) {
                $errors['username'] = '用户名需为 3–24 位字母、数字或下划线。';
            }

            if (strlen($password) < 8 || strlen($password) > 72) {
                $errors['password'] = '密码需为 8–72 个字符。';
            }
        }

        if (Text::length($displayName) < 2 || Text::length($displayName) > 20) {
            $errors['displayName'] = '昵称需为 2–20 个字符。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查账号信息。', ['errors' => $errors]);
        }

        $store = new UserStore();

        try {
            if ($id === '') {
                $created = $store->create($username, $displayName, $password, $role === 'admin' ? 'admin' : 'user');

                if ($created === null) {
                    throw HttpException::conflict('这个用户名已经被使用。');
                }

                $this->logger->info('admin_user_create', ['id' => $created['id'], 'operator' => $this->user['username']]);

                $this->audit->record(
                    $this->user,
                    'user.create',
                    ['type' => 'user', 'id' => (string) $created['id'], 'name' => $displayName],
                    sprintf(
                        '创建账号「%s」（@%s%s）',
                        $displayName,
                        $username,
                        $role === 'admin' ? '，管理员' : '',
                    ),
                );

                return Json::ok($response, ['status' => 'ok', 'data' => $created, 'message' => '账号已创建。'], 201);
            }

            $beforeUser = $store->findById($id);

            // 不允许把自己降级，也不允许把最后一个管理员降级。
            if ($role === 'user' && !AdminGuard::hasConfiguredWhitelist()) {
                if ($id === $this->user['id']) {
                    throw HttpException::conflict('不能取消自己的管理权限。');
                }

                $wasAdmin = $beforeUser !== null && AdminGuard::isAdmin($beforeUser);

                if ($wasAdmin && $store->countAdmins() <= 1) {
                    throw HttpException::conflict('至少要保留一个管理员账号。');
                }
            }

            $updated = $store->updateAccount($id, $displayName, $username, $role === '' ? null : $role);

            $this->logger->info('admin_user_update', ['id' => $id, 'operator' => $this->user['username']]);

            $changed = [];

            if ($beforeUser !== null) {
                if (($beforeUser['displayName'] ?? '') !== $displayName) {
                    $changed[] = '昵称';
                }

                if (($beforeUser['username'] ?? '') !== $username) {
                    $changed[] = '用户名';
                }

                if ($role !== '' && ($beforeUser['role'] ?? 'user') !== $role) {
                    $changed[] = $role === 'admin' ? '角色改为管理员' : '角色改为普通用户';
                }
            }

            $this->audit->record(
                $this->user,
                'user.update',
                ['type' => 'user', 'id' => $id, 'name' => $displayName],
                sprintf('修改账号「%s」%s', $displayName, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
                $changed,
            );

            return Json::ok($response, ['status' => 'ok', 'data' => $updated, 'message' => '账号已更新。']);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserNameTaken $exception) {
            throw HttpException::conflict($exception->getMessage());
        } catch (UserNotFound $exception) {
            throw HttpException::notFound($exception->getMessage());
        } catch (\Throwable) {
            throw new HttpException(500, '账号服务暂时不可用。');
        }
    }

    public function resetPassword(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($id === '') {
            throw HttpException::badRequest('缺少账号 id。');
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            throw HttpException::unprocessable(
                '密码需为 8–72 个字符。',
                ['errors' => ['password' => '密码需为 8–72 个字符。']],
            );
        }

        try {
            if (!(new UserStore())->updatePassword($id, $password)) {
                throw HttpException::notFound('账号不存在。');
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserNotFound $exception) {
            throw HttpException::notFound($exception->getMessage());
        } catch (\Throwable) {
            throw new HttpException(500, '账号服务暂时不可用。');
        }

        $this->logger->info('admin_user_password', ['id' => $id, 'operator' => $this->user['username']]);

        $target = (new UserStore())->findById($id);
        $name = (string) ($target['displayName'] ?? $id);

        $this->audit->record(
            $this->user,
            'user.password',
            ['type' => 'user', 'id' => $id, 'name' => $name],
            sprintf('重置账号「%s」的密码', $name),
        );

        return Json::ok($response, ['status' => 'ok', 'message' => '密码已重置。']);
    }

    public function delete(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            throw HttpException::badRequest('缺少账号 id。');
        }

        if ($id === $this->user['id']) {
            throw HttpException::conflict('不能删除当前登录的账号。');
        }

        $deleteStore = new UserStore();
        $deleteTarget = $deleteStore->findById($id);

        // 最后一个管理员不能被删掉，否则后台再也没人能进。
        if (
            $deleteTarget !== null
            && !AdminGuard::hasConfiguredWhitelist()
            && AdminGuard::isAdmin($deleteTarget)
            && $deleteStore->countAdmins() <= 1
        ) {
            throw HttpException::conflict('至少要保留一个管理员账号。');
        }

        $deletedFavorites = (new FavoriteStore())->countFor($id);
        $deletedMenus = (new MenuPlanStore())->countFor($id);

        try {
            if (!(new UserStore())->remove($id)) {
                throw HttpException::notFound('账号不存在。');
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (UserNotFound $exception) {
            throw HttpException::notFound($exception->getMessage());
        } catch (\Throwable) {
            throw new HttpException(500, '账号服务暂时不可用。');
        }

        // 账号没了，残留的登录会话、收藏、菜单与未处理投稿要一并清掉。
        $killed = SessionInspector::destroyForUser(dirname(__DIR__, 4) . '/storage/sessions', $id);
        (new FavoriteStore())->clear($id);
        (new MenuPlanStore())->clear($id);
        $deletedSubmissions = (new CommunityStore())->deleteSubmissionsFor($id);

        $this->logger->info('admin_user_delete', ['id' => $id, 'sessions' => $killed, 'operator' => $this->user['username']]);

        $this->audit->record(
            $this->user,
            'user.delete',
            ['type' => 'user', 'id' => $id, 'name' => (string) ($deleteTarget['displayName'] ?? $id)],
            sprintf(
                '删除账号「%s」（@%s），清理 %d 个会话、%d 条收藏、%d 份菜单、%d 篇投稿',
                (string) ($deleteTarget['displayName'] ?? $id),
                (string) ($deleteTarget['username'] ?? $id),
                $killed,
                $deletedFavorites,
                $deletedMenus,
                $deletedSubmissions,
            ),
        );

        return Json::ok($response, ['status' => 'ok', 'message' => '账号已删除。']);
    }
}
