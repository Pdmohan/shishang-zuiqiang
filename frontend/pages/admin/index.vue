<template>
  <div class="admin">
    <header class="admin-top">
      <div class="admin-top-inner">
        <div class="admin-brand">
          <span class="admin-mark">食</span>
          <div class="admin-brand-text">
            <strong>内容管理后台</strong>
            <span>食上最强 · 数据维护</span>
          </div>
        </div>
        <div class="admin-top-actions">
          <a class="admin-ghost" href="/" target="_blank" rel="noopener">
            <UIcon name="i-ri-external-link-line" size="15" />
            查看前台
          </a>
          <button v-if="user" type="button" class="admin-user" @click="logout(user)">
            <span class="admin-avatar">{{ user.displayName.slice(0, 1) }}</span>
            <span class="admin-user-name">{{ user.displayName }}</span>
            <UIcon name="i-ri-logout-box-r-line" size="15" />
          </button>
        </div>
      </div>
    </header>

    <div class="admin-body">
      <aside class="admin-side">
        <nav class="admin-nav" aria-label="后台模块">
          <button
            v-for="item in modules"
            :key="item.id"
            type="button"
            class="admin-nav-item"
            :class="{ active: active === item.id }"
            :aria-current="active === item.id ? 'page' : undefined"
            @click="switchModule(item.id)"
          >
            <UIcon :name="item.icon" size="17" />
            <span>{{ item.name }}</span>
            <em v-if="item.id === 'overview' && (overview?.issues ?? 0) > 0" class="admin-nav-badge">{{ overview?.issues }}</em>
            <em v-if="item.id === 'submissions' && pendingSubmissions.length" class="admin-nav-badge">{{ pendingSubmissions.length }}</em>
          </button>
        </nav>

        <div v-if="overview" class="admin-stat">
          <div class="admin-stat-row"><span>菜谱</span><strong>{{ overview.recipes }}</strong></div>
          <div class="admin-stat-row"><span>食材</span><strong>{{ overview.ingredients }}</strong></div>
          <div class="admin-stat-row">
            <span>今日操作</span>
            <strong>{{ overview.todayActions ?? 0 }}</strong>
          </div>
          <div class="admin-stat-row">
            <span>数据体检</span>
            <strong :class="overview.auditOk ? 'ok' : 'warn'">{{ overview.auditOk ? '通过' : `${overview.issues} 项` }}</strong>
          </div>
        </div>

        <p class="admin-side-note">
          数据直接写入 <code>backend/data/</code>，保存后前台刷新即可看到。
        </p>
      </aside>

      <main class="admin-main">
        <div v-if="authState === 'checking'" class="admin-empty">正在检查登录状态…</div>

        <div v-else-if="authState === 'forbidden'" class="admin-lock">
          <UIcon name="i-ri-shield-check-line" size="34" />
          <h1>没有后台权限</h1>
          <p>
            当前账号<template v-if="user">（@{{ user.username }}）</template>不是管理员。
            管理员可以在「用户管理」里把账号角色改为管理员。
          </p>
          <div class="admin-lock-actions">
            <NuxtLink to="/" class="admin-primary">回首页</NuxtLink>
            <button type="button" class="admin-ghost" @click="openAuthModal('login')">换个账号登录</button>
          </div>
        </div>

        <div v-else-if="authState === 'denied'" class="admin-lock">
          <UIcon name="i-ri-lock-2-line" size="34" />
          <h1>需要登录</h1>
          <p>后台管理沿用前台账号，请先登录再进入。</p>
          <div class="admin-lock-actions">
            <NuxtLink to="/" class="admin-primary">回首页登录</NuxtLink>
            <button type="button" class="admin-ghost" @click="openAuthModal('login')">打开登录弹窗</button>
          </div>
        </div>

        <template v-else>
          <!-- 概览 -->
          <section v-if="active === 'overview'">
            <PageTitle
              eyebrow="Overview"
              title="数据总览"
              desc="一眼看清菜谱、食材与分类的分布，并随时做一次数据体检。"
            />

            <div v-if="overview" class="admin-cards">
              <article v-for="card in overviewCards" :key="card.label" class="admin-card">
                <span class="admin-card-label">{{ card.label }}</span>
                <strong class="admin-card-value">{{ card.value }}</strong>
                <span class="admin-card-hint">{{ card.hint }}</span>
              </article>
            </div>

            <div class="admin-columns">
              <section class="admin-panel">
                <h2 class="admin-panel-title">菜谱分类分布</h2>
                <ul class="admin-bars">
                  <li v-for="item in overview?.recipesPerCategory ?? []" :key="item.id">
                    <span class="admin-bar-label">{{ item.name }}</span>
                    <span class="admin-bar-track">
                      <i :style="{ width: barWidth(item.count, maxRecipeCount) }" />
                    </span>
                    <span class="admin-bar-value">{{ item.count }}</span>
                  </li>
                </ul>
              </section>

              <section class="admin-panel">
                <h2 class="admin-panel-title">食材分类分布</h2>
                <ul class="admin-bars">
                  <li v-for="item in overview?.ingredientsPerCategory ?? []" :key="item.id">
                    <span class="admin-bar-label">{{ item.name }}</span>
                    <span class="admin-bar-track">
                      <i :style="{ width: barWidth(item.count, maxIngredientCount) }" />
                    </span>
                    <span class="admin-bar-value">{{ item.count }}</span>
                  </li>
                </ul>
              </section>
            </div>

            <section class="admin-panel">
              <div class="admin-panel-head">
                <h2 class="admin-panel-title">数据体检</h2>
                <button type="button" class="admin-ghost" :disabled="auditLoading" @click="runAudit">
                  {{ auditLoading ? '检查中…' : '重新检查' }}
                </button>
              </div>

              <p v-if="audit?.ok" class="admin-ok">
                <UIcon name="i-ri-shield-check-line" size="16" />
                全部通过：没有发现失效引用或重复 id。
              </p>

              <ul v-else-if="audit?.issues.length" class="admin-issues">
                <li v-for="(issue, index) in audit.issues" :key="index" :class="issue.level">
                  <span class="admin-issue-level">{{ issue.level === 'error' ? '错误' : '提示' }}</span>
                  <span>{{ issue.message }}</span>
                </li>
              </ul>

              <p v-else class="admin-muted">尚未检查。</p>

              <div class="admin-cleanup">
                <div>
                  <strong>清理失效引用</strong>
                  <p class="admin-muted">
                    菜谱被删除后，个别账号的收藏或菜单里可能还留着它的 id。这里一次性清干净，后台统计才会和用户看到的一致。
                  </p>
                </div>
                <button type="button" class="admin-ghost" :disabled="cleanupLoading" @click="runCleanup">
                  {{ cleanupLoading ? '清理中…' : '立即清理' }}
                </button>
              </div>
            </section>
          </section>

          <!-- 菜谱管理 -->
          <section v-else-if="active === 'recipes'">
            <PageTitle
              eyebrow="Recipes"
              title="菜谱管理"
              desc="新增、修改、删除菜谱，并可从食材库挑选配料。"
            >
              <template #actions>
                <button type="button" class="admin-primary" @click="startCreateRecipe">新建菜谱</button>
              </template>
            </PageTitle>

            <div class="admin-toolbar">
              <div class="admin-chips">
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: recipeFilter.category === '' }"
                  @click="setRecipeCategory('')"
                >全部</button>
                <button
                  v-for="item in recipeCategories"
                  :key="item.id"
                  type="button"
                  class="admin-chip"
                  :class="{ active: recipeFilter.category === item.id }"
                  @click="setRecipeCategory(item.id)"
                >{{ item.name }}</button>
              </div>
              <input
                v-model.trim="recipeFilter.keyword"
                type="search"
                class="admin-search"
                placeholder="搜索菜名 / 口味 / 简介"
                @input="debouncedLoadRecipes"
              >
            </div>

            <div v-if="recipesLoading" class="admin-empty">加载中…</div>
            <div v-else-if="!recipes.length" class="admin-empty">没有匹配的菜谱。</div>

            <div v-else class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>菜名</th>
                    <th>分类</th>
                    <th>难度</th>
                    <th class="num">耗时</th>
                    <th class="num">食材</th>
                    <th class="num">步骤</th>
                    <th class="num">操作</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in recipes" :key="item.id">
                    <td>
                      <strong>{{ item.name }}</strong>
                      <span class="admin-id">{{ item.id }}</span>
                    </td>
                    <td>{{ item.categoryName }}</td>
                    <td>{{ difficultyText[item.difficulty] ?? item.difficulty }}</td>
                    <td class="num">{{ item.time }} 分</td>
                    <td class="num">{{ item.ingredientCount }}</td>
                    <td class="num">{{ item.stepCount }}</td>
                    <td class="num">
                      <div class="admin-row-actions">
                        <button type="button" class="admin-link" @click="editRecipe(item.id)">编辑</button>
                        <button type="button" class="admin-link danger" @click="removeRecipe(item)">删除</button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 食材管理 -->
          <section v-else-if="active === 'ingredients'">
            <PageTitle
              eyebrow="Ingredients"
              title="食材管理"
              desc="维护食材的当季、储存与挑选要点；被菜谱引用的食材不能直接删除。"
            >
              <template #actions>
                <button type="button" class="admin-primary" @click="startCreateIngredient">新建食材</button>
              </template>
            </PageTitle>

            <div class="admin-toolbar">
              <div class="admin-chips">
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: ingredientFilter.category === '' }"
                  @click="setIngredientCategory('')"
                >全部</button>
                <button
                  v-for="item in ingredientCategories"
                  :key="item.id"
                  type="button"
                  class="admin-chip"
                  :class="{ active: ingredientFilter.category === item.id }"
                  @click="setIngredientCategory(item.id)"
                >{{ item.name }}</button>
              </div>
              <input
                v-model.trim="ingredientFilter.keyword"
                type="search"
                class="admin-search"
                placeholder="搜索食材名称 / 索引"
                @input="debouncedLoadIngredients"
              >
            </div>

            <div v-if="ingredientsLoading" class="admin-empty">加载中…</div>
            <div v-else-if="!ingredients.length" class="admin-empty">没有匹配的食材。</div>

            <div v-else class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>食材</th>
                    <th>分类</th>
                    <th>当季</th>
                    <th class="num">被引用</th>
                    <th class="num">操作</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in ingredients" :key="item.id">
                    <td>
                      <strong>{{ item.name }}</strong>
                      <span class="admin-id">{{ item.id }}</span>
                    </td>
                    <td>{{ ingredientCategoryName(item.category) }}</td>
                    <td class="admin-cell-clip">{{ item.season }}</td>
                    <td class="num">
                      <span class="admin-badge" :class="{ used: (item.usedBy ?? 0) > 0 }">{{ item.usedBy ?? 0 }}</span>
                    </td>
                    <td class="num">
                      <div class="admin-row-actions">
                        <button type="button" class="admin-link" @click="editIngredient(item.id)">编辑</button>
                        <button type="button" class="admin-link danger" @click="removeIngredient(item)">删除</button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <!-- 用户管理 -->
          <section v-else-if="active === 'users'">
            <PageTitle
              eyebrow="Users"
              title="用户管理"
              desc="维护登录账号的昵称、用户名与密码，并查看当前在线情况。"
            >
              <template #actions>
                <button type="button" class="admin-primary" @click="startCreateUser">新建账号</button>
              </template>
            </PageTitle>

            <div class="admin-toolbar">
              <div class="admin-chips">
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: userFilter.state === '' }"
                  @click="setUserState('')"
                >全部</button>
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: userFilter.state === 'online' }"
                  @click="setUserState('online')"
                >在线</button>
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: userFilter.state === 'offline' }"
                  @click="setUserState('offline')"
                >离线</button>
              </div>
              <input
                v-model.trim="userFilter.keyword"
                type="search"
                class="admin-search"
                placeholder="搜索用户名 / 昵称"
                @input="debouncedLoadUsers"
              >
            </div>

            <div v-if="userSummary" class="admin-user-summary">
              <span>共 <strong>{{ userSummary.total }}</strong> 个账号</span>
              <span class="dot">·</span>
              <span>管理员 <strong>{{ userSummary.admins }}</strong> 个</span>
              <span class="dot">·</span>
              <span>当前在线 <strong class="ok">{{ userSummary.online }}</strong></span>
              <span class="dot">·</span>
              <span>活动会话 <strong>{{ userSummary.sessions }}</strong> 个</span>
            </div>

            <p v-if="userSummary?.roleSource === 'whitelist'" class="admin-side-note admin-role-note">
              当前用环境变量 <code>ADMIN_USERNAMES</code> 指定管理员名单，因此这里的角色标签只是展示；要按角色授权请去掉该变量。
            </p>

            <div v-if="usersLoading" class="admin-empty">加载中…</div>
            <div v-else-if="!users.length" class="admin-empty">没有匹配的账号。</div>

            <div v-else class="admin-table-wrap">
              <table class="admin-table wide">
                <thead>
                  <tr>
                    <th>账号</th>
                    <th>用户名</th>
                    <th>状态</th>
                    <th>最近活动</th>
                    <th>加入时间</th>
                    <th class="num">收藏 / 菜单</th>
                    <th class="num">操作</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in users" :key="item.id">
                    <td>
                      <div class="admin-user-cell">
                        <UserAvatar :emoji="item.avatarEmoji" :color="item.avatarColor" :size="30" />
                        <div class="admin-user-meta">
                          <strong>
                            {{ item.displayName }}
                            <span v-if="item.isSelf" class="admin-badge self">本人</span>
                            <span class="admin-badge" :class="item.role === 'admin' ? 'role-admin' : 'role-user'">
                              {{ item.role === 'admin' ? '管理员' : '普通' }}
                            </span>
                          </strong>
                          <span class="admin-id">{{ item.id }}</span>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span class="admin-user-name-cell">@{{ item.username }}</span>
                      <span v-if="item.bio" class="admin-user-bio">{{ item.bio }}</span>
                    </td>
                    <td>
                      <span class="admin-badge" :class="item.online ? 'online' : ''">
                        {{ userState(item) }}
                      </span>
                    </td>
                    <td class="nowrap">{{ lastSeenText(item.lastSeenAt) }}</td>
                    <td class="nowrap">
                      {{ joinedText(item.createdAt) }}
                      <span v-if="preferenceText(item)" class="admin-user-pref">{{ preferenceText(item) }}</span>
                    </td>
                    <td class="num">
                      <span class="admin-count-pair">
                        <span :class="item.favorites > 0 ? 'admin-count' : 'admin-count zero'">{{ item.favorites }}</span>
                        <i aria-hidden="true">/</i>
                        <span :class="item.menus > 0 ? 'admin-count menu' : 'admin-count zero'">{{ item.menus }}</span>
                      </span>
                    </td>
                    <td class="num">
                      <div class="admin-row-actions admin-row-actions-wide">
                        <button type="button" class="admin-link" @click="editUser(item)">编辑</button>
                        <span class="admin-row-sep" aria-hidden="true" />
                        <button type="button" class="admin-link neutral" @click="resetUserPassword(item)">重置密码</button>
                        <span class="admin-row-sep" aria-hidden="true" />
                        <button
                          type="button"
                          class="admin-link danger"
                          :disabled="item.isSelf"
                          @click="removeUser(item)"
                        >删除</button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <p class="admin-side-note admin-users-note">
              收藏与菜单都按账号保存在服务端，这里是真实数量；未登录时点的心形只存在本机，登录后会自动合并进账号。
            </p>
          </section>

          <!-- 操作日志 -->
          <section v-else-if="active === 'logs'">
            <PageTitle
              eyebrow="Activity"
              title="操作日志"
              desc="后台对菜谱、食材与账号的每一次改动都记在这里，出问题能追到人和时间。"
            >
              <template #actions>
                <button type="button" class="admin-ghost" :disabled="opLogsLoading" @click="loadOpLogs()">
                  <UIcon name="i-ri-refresh-line" size="15" />
                  刷新
                </button>
              </template>
            </PageTitle>

            <div class="admin-toolbar">
              <div class="admin-chips">
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: opLogFilter.category === '' }"
                  @click="setOpLogCategory('')"
                >全部</button>
                <button
                  v-for="item in opLogCategoryFacets"
                  :key="item.id"
                  type="button"
                  class="admin-chip"
                  :class="{ active: opLogFilter.category === item.id }"
                  @click="setOpLogCategory(item.id)"
                >
                  {{ item.label }}
                  <em v-if="item.count > 0">{{ item.count }}</em>
                </button>
              </div>
              <input
                v-model.trim="opLogFilter.keyword"
                type="search"
                class="admin-search"
                placeholder="搜索操作人 / 对象"
                @input="debouncedLoadOpLogs"
              >
            </div>

            <div class="admin-toolbar admin-toolbar-sub">
              <div class="admin-chips">
                <button
                  v-for="range in opLogRanges"
                  :key="range.days"
                  type="button"
                  class="admin-chip small"
                  :class="{ active: opLogFilter.days === range.days }"
                  @click="setOpLogDays(range.days)"
                >{{ range.label }}</button>
              </div>
              <span class="admin-log-hint">日志按月存放，保留最近 12 个月</span>
            </div>

            <div v-if="opLogPage" class="admin-user-summary">
              <span>范围内 <strong>{{ opLogPage.summary.total }}</strong> 条</span>
              <span class="dot">·</span>
              <span>今日 <strong class="ok">{{ opLogPage.summary.today }}</strong></span>
              <span class="dot">·</span>
              <span>近 7 天 <strong>{{ opLogPage.summary.week }}</strong></span>
              <span class="dot">·</span>
              <span>操作人 <strong>{{ opLogPage.summary.actors }}</strong> 位</span>
            </div>

            <div v-if="opLogsLoading && !opLogs.length" class="admin-empty">加载中…</div>
            <div v-else-if="!opLogs.length" class="admin-empty">这段时间还没有操作记录。</div>

            <ol v-else class="admin-log-list">
              <li v-for="entry in opLogs" :key="entry.id" class="admin-log-item">
                <span class="admin-log-dot" :class="entry.category" aria-hidden="true" />
                <div class="admin-log-body">
                  <div class="admin-log-head">
                    <strong class="admin-log-actor">{{ entry.actor.displayName }}</strong>
                    <span class="admin-log-summary">{{ entry.summary }}</span>
                    <time class="admin-log-time">{{ auditTime(entry.at) }}</time>
                  </div>
                  <div class="admin-log-meta">
                    <span class="admin-log-tag" :class="entry.category">{{ entry.categoryLabel }}</span>
                    <span v-if="entry.actor.username">@{{ entry.actor.username }}</span>
                    <span v-if="entry.ip" class="admin-log-ip">{{ entry.ip }}</span>
                    <span v-if="entry.changes.length" class="admin-log-changes">
                      <em v-for="field in entry.changes" :key="field">{{ field }}</em>
                    </span>
                  </div>
                </div>
              </li>
            </ol>

            <div v-if="opLogPage?.hasMore" class="admin-log-more">
              <button type="button" class="admin-ghost" :disabled="opLogsLoading" @click="loadMoreOpLogs">
                {{ opLogsLoading ? '加载中…' : `加载更多（还有 ${opLogPage.total - opLogs.length} 条）` }}
              </button>
            </div>
          </section>

          <!-- 投稿审核 -->
          <section v-else-if="active === 'submissions'">
            <PageTitle
              eyebrow="Submissions"
              title="投稿审核"
              desc="审核用户提交的菜谱。通过后会直接写入菜谱库，退回时可以留下修改建议。"
            >
              <template #actions>
                <button type="button" class="admin-ghost" :disabled="submissionsLoading" @click="loadSubmissions">
                  {{ submissionsLoading ? '刷新中…' : '刷新列表' }}
                </button>
              </template>
            </PageTitle>

            <div class="admin-toolbar">
              <div class="admin-chips">
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: submissionFilter === 'pending' }"
                  @click="submissionFilter = 'pending'"
                >待审核 {{ pendingSubmissions.length }}</button>
                <button
                  type="button"
                  class="admin-chip"
                  :class="{ active: submissionFilter === 'all' }"
                  @click="submissionFilter = 'all'"
                >全部 {{ submissions.length }}</button>
              </div>
              <span class="admin-muted">通过后会自动生成不会冲突的菜谱 id</span>
            </div>

            <div v-if="submissionsLoading" class="admin-empty">加载中…</div>
            <div v-else-if="!filteredSubmissions.length" class="admin-empty">当前没有待处理的投稿。</div>

            <div v-else class="admin-submission-list">
              <article v-for="item in filteredSubmissions" :key="item.id" class="admin-submission-card">
                <header>
                  <div>
                    <span class="admin-submission-status" :class="item.status">{{ submissionStatus(item.status) }}</span>
                    <h3>{{ item.recipe.name }}</h3>
                    <p>{{ item.authorName }} · {{ joinedText(item.createdAt) }}</p>
                  </div>
                  <span class="admin-id">{{ item.id }}</span>
                </header>

                <p class="admin-submission-summary">{{ item.recipe.summary }}</p>

                <dl class="admin-submission-facts">
                  <div><dt>分类</dt><dd>{{ submissionCategoryName(item.recipe.category) }}</dd></div>
                  <div><dt>耗时</dt><dd>{{ item.recipe.time }} 分钟</dd></div>
                  <div><dt>份量</dt><dd>{{ item.recipe.servings }} 人份</dd></div>
                  <div><dt>食材</dt><dd>{{ item.recipe.ingredients.length }} 种</dd></div>
                  <div><dt>步骤</dt><dd>{{ item.recipe.steps.length }} 步</dd></div>
                </dl>

                <details class="admin-submission-detail">
                  <summary>查看食材与步骤</summary>
                  <div class="admin-submission-detail-body">
                    <ul>
                      <li v-for="ingredient in item.recipe.ingredients" :key="`${ingredient.id}-${ingredient.amount}`">
                        <strong>{{ ingredientName(ingredient.id) }}</strong>
                        <span>{{ ingredient.amount }} · {{ ingredient.role === 'main' ? '主料' : '辅料' }}</span>
                      </li>
                    </ul>
                    <ol>
                      <li v-for="(step, index) in item.recipe.steps" :key="index">{{ step }}</li>
                    </ol>
                  </div>
                </details>

                <footer>
                  <p v-if="item.reviewedBy" class="admin-submission-reviewer">
                    {{ item.status === 'approved' ? '收录人' : '退回人' }}：{{ item.reviewedBy }} · {{ joinedText(item.updatedAt) }}
                  </p>
                  <p v-if="item.reviewNote" class="admin-submission-review">{{ item.reviewNote }}</p>
                  <NuxtLink v-if="item.recipeId" :to="`/recipes/${item.recipeId}`" target="_blank" class="admin-link">
                    查看已收录菜谱
                  </NuxtLink>
                  <div v-if="item.status === 'pending'" class="admin-submission-actions">
                    <button type="button" class="admin-link danger" @click="rejectSubmission(item)">退回</button>
                    <button type="button" class="admin-primary" :disabled="submissionPendingId === item.id" @click="approveSubmission(item)">
                      {{ submissionPendingId === item.id ? '处理中…' : '通过并收录' }}
                    </button>
                  </div>
                </footer>
              </article>
            </div>
          </section>
        </template>
      </main>
    </div>

    <!-- 菜谱编辑抽屉 -->
    <div v-if="recipeEditor.open" class="admin-drawer-mask" @click.self="closeRecipeEditor">
      <aside class="admin-drawer" role="dialog" aria-modal="true" aria-label="编辑菜谱">
        <header class="admin-drawer-head">
          <div>
            <p class="admin-drawer-kicker">{{ recipeEditor.isNew ? 'New recipe' : 'Edit recipe' }}</p>
            <h2>{{ recipeEditor.isNew ? '新建菜谱' : recipeEditor.form.name || '编辑菜谱' }}</h2>
          </div>
          <button type="button" class="admin-icon-btn" aria-label="关闭" @click="closeRecipeEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="recipeEditor.error" class="admin-alert">{{ recipeEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field">
              <span>菜名 <em>*</em></span>
              <input v-model.trim="recipeEditor.form.name" type="text" placeholder="例如：西红柿炒鸡蛋">
            </label>
            <label class="admin-field">
              <span>菜谱 id <em>*</em></span>
              <input v-model.trim="recipeEditor.form.id" type="text" placeholder="xihongshi-chao-jidan" :disabled="!recipeEditor.isNew">
            </label>
            <label class="admin-field">
              <span>分类 <em>*</em></span>
              <select v-model="recipeEditor.form.category">
                <option v-for="item in recipeCategories" :key="item.id" :value="item.id">{{ item.name }}</option>
              </select>
            </label>
            <label class="admin-field">
              <span>难度 <em>*</em></span>
              <select v-model="recipeEditor.form.difficulty">
                <option value="easy">新手友好</option>
                <option value="medium">需要些功夫</option>
                <option value="hard">挑战进阶</option>
              </select>
            </label>
            <label class="admin-field">
              <span>耗时（分钟）<em>*</em></span>
              <input v-model.number="recipeEditor.form.time" type="number" min="1" max="600">
            </label>
            <label class="admin-field">
              <span>人份 <em>*</em></span>
              <input v-model.number="recipeEditor.form.servings" type="number" min="1" max="20">
            </label>
            <label class="admin-field full">
              <span>口味 <em>*</em></span>
              <input v-model.trim="recipeEditor.form.taste" type="text" placeholder="例如：酸甜、咸鲜微辣">
            </label>
            <label class="admin-field full">
              <span>简介 <em>*</em></span>
              <textarea v-model.trim="recipeEditor.form.summary" rows="2" placeholder="一句话说明这道菜的特点" />
            </label>
          </div>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>食材</h3>
              <button type="button" class="admin-link" @click="addRecipeIngredient">+ 添加一行</button>
            </div>
            <div v-for="(row, index) in recipeEditor.form.ingredients" :key="index" class="admin-ing-row">
              <select v-model="row.id">
                <option value="">选择食材</option>
                <optgroup v-for="group in ingredientOptions" :key="group.id" :label="group.name">
                  <option v-for="opt in group.items" :key="opt.id" :value="opt.id">{{ opt.name }}</option>
                </optgroup>
              </select>
              <input v-model.trim="row.amount" type="text" placeholder="用量，如 200 克">
              <select v-model="row.role">
                <option value="main">主料</option>
                <option value="seasoning">辅料/调味</option>
              </select>
              <button type="button" class="admin-icon-btn" aria-label="删除这一行" @click="recipeEditor.form.ingredients.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
            <p v-if="!recipeEditor.form.ingredients.length" class="admin-muted">还没有食材，点击右上角添加。</p>
          </section>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>制作步骤</h3>
              <button type="button" class="admin-link" @click="recipeEditor.form.steps.push('')">+ 添加步骤</button>
            </div>
            <div v-for="(_, index) in recipeEditor.form.steps" :key="index" class="admin-step-row">
              <span class="admin-step-no">{{ String(index + 1).padStart(2, '0') }}</span>
              <textarea v-model="recipeEditor.form.steps[index]" rows="2" placeholder="描述这一步要做什么" />
              <button type="button" class="admin-icon-btn" aria-label="删除这一步" @click="recipeEditor.form.steps.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
            <p v-if="!recipeEditor.form.steps.length" class="admin-muted">还没有步骤，点击右上角添加。</p>
          </section>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>小贴士</h3>
              <button type="button" class="admin-link" @click="recipeEditor.form.tips.push('')">+ 添加贴士</button>
            </div>
            <div v-for="(_, index) in recipeEditor.form.tips" :key="index" class="admin-tip-row">
              <textarea v-model="recipeEditor.form.tips[index]" rows="1" placeholder="可选，例如：番茄先炒出汁" />
              <button type="button" class="admin-icon-btn" aria-label="删除这条贴士" @click="recipeEditor.form.tips.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
          </section>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="admin-ghost" @click="closeRecipeEditor">取消</button>
          <button type="button" class="admin-primary" :disabled="recipeEditor.saving" @click="saveRecipe">
            {{ recipeEditor.saving ? '保存中…' : '保存菜谱' }}
          </button>
        </footer>
      </aside>
    </div>

    <!-- 食材编辑抽屉 -->
    <div v-if="ingredientEditor.open" class="admin-drawer-mask" @click.self="closeIngredientEditor">
      <aside class="admin-drawer narrow" role="dialog" aria-modal="true" aria-label="编辑食材">
        <header class="admin-drawer-head">
          <div>
            <p class="admin-drawer-kicker">{{ ingredientEditor.isNew ? 'New ingredient' : 'Edit ingredient' }}</p>
            <h2>{{ ingredientEditor.isNew ? '新建食材' : ingredientEditor.form.name || '编辑食材' }}</h2>
          </div>
          <button type="button" class="admin-icon-btn" aria-label="关闭" @click="closeIngredientEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="ingredientEditor.error" class="admin-alert">{{ ingredientEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field">
              <span>名称 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.name" type="text" placeholder="例如：番茄">
            </label>
            <label class="admin-field">
              <span>食材 id <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.id" type="text" placeholder="fanqie" :disabled="!ingredientEditor.isNew">
            </label>
            <label class="admin-field full">
              <span>分类 <em>*</em></span>
              <select v-model="ingredientEditor.form.category">
                <option v-for="item in ingredientCategories" :key="item.id" :value="item.id">{{ item.name }}</option>
              </select>
            </label>
            <label class="admin-field full">
              <span>当季 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.season" type="text" placeholder="例如：夏秋">
            </label>
            <label class="admin-field full">
              <span>储存 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.storage" type="text" placeholder="例如：常温存放，成熟后冷藏">
            </label>
            <label class="admin-field full">
              <span>挑选 <em>*</em></span>
              <textarea v-model.trim="ingredientEditor.form.pick" rows="2" placeholder="如何挑到好的" />
            </label>
          </div>

          <div v-if="ingredientEditor.usedBy.length" class="admin-ref-box">
            <h3>正被 {{ ingredientEditor.usedBy.length }} 道菜谱使用</h3>
            <ul>
              <li v-for="item in ingredientEditor.usedBy" :key="item.id">
                <strong>{{ item.name }}</strong>
                <span>{{ item.amount }} · {{ item.role === 'main' ? '主料' : '辅料' }}</span>
              </li>
            </ul>
            <p class="admin-muted">改名会影响 id 引用，请谨慎；删除前需先调整这些菜谱。</p>
          </div>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="admin-ghost" @click="closeIngredientEditor">取消</button>
          <button type="button" class="admin-primary" :disabled="ingredientEditor.saving" @click="saveIngredient">
            {{ ingredientEditor.saving ? '保存中…' : '保存食材' }}
          </button>
        </footer>
      </aside>
    </div>

    <!-- 账号编辑抽屉 -->
    <div v-if="userEditor.open" class="admin-drawer-mask" @click.self="closeUserEditor">
      <aside class="admin-drawer narrow" role="dialog" aria-modal="true" aria-label="编辑账号">
        <header class="admin-drawer-head">
          <div>
            <p class="admin-drawer-kicker">{{ userEditor.isNew ? 'New account' : 'Edit account' }}</p>
            <h2>{{ userEditor.isNew ? '新建账号' : (userEditor.form.displayName || '编辑账号') }}</h2>
          </div>
          <button type="button" class="admin-icon-btn" aria-label="关闭" @click="closeUserEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="userEditor.error" class="admin-alert">{{ userEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field full">
              <span>昵称 <em>*</em></span>
              <input v-model.trim="userEditor.form.displayName" type="text" placeholder="2–20 个字符">
            </label>
            <label class="admin-field full">
              <span>用户名 <em>*</em></span>
              <input v-model.trim="userEditor.form.username" type="text" placeholder="3–24 位字母、数字或下划线">
            </label>
            <label class="admin-field full">
              <span>角色</span>
              <select v-model="userEditor.form.role">
                <option value="user">普通用户 · 只能使用前台</option>
                <option value="admin">管理员 · 可进入后台</option>
              </select>
            </label>
            <label v-if="userEditor.isNew" class="admin-field full">
              <span>初始密码 <em>*</em></span>
              <input v-model="userEditor.form.password" type="password" placeholder="至少 8 位">
            </label>
          </div>

          <div v-if="!userEditor.isNew" class="admin-ref-box">
            <h3>修改说明</h3>
            <p class="admin-muted">
              改名只影响昵称与用户名的显示，不会改动密码。需要更换密码请回到列表使用「重置密码」。
            </p>
            <p class="admin-muted">
              管理员可以进入后台；不允许取消自己的权限，也不允许把最后一个管理员降级。
            </p>
          </div>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="admin-ghost" @click="closeUserEditor">取消</button>
          <button type="button" class="admin-primary" :disabled="userEditor.saving" @click="saveUser">
            {{ userEditor.saving ? '保存中…' : '保存账号' }}
          </button>
        </footer>
      </aside>
    </div>

    <div v-if="toast" class="admin-toast" :class="toast.type">{{ toast.message }}</div>
  </div>
</template>

<script setup lang="ts">
import type {
  AdminAuditCategory,
  AdminAuditEntry,
  AdminAuditPage,
  AdminCategory,
  AdminIngredient,
  AdminOverview,
  AdminRecipe,
  AdminRecipeIngredient,
  AdminRecipeSummary,
  AdminSubmission,
  AdminUser,
  AdminUserSummary,
} from '~/composables/useAdminApi'
import type { AuthUser } from '~/composables/useAuth'

type ModuleId = 'overview' | 'recipes' | 'ingredients' | 'users' | 'logs' | 'submissions'
type AuthState = 'checking' | 'denied' | 'forbidden' | 'ready'

const modules: Array<{ id: ModuleId, name: string, icon: string }> = [
  { id: 'overview', name: '数据总览', icon: 'i-ri-dashboard-line' },
  { id: 'recipes', name: '菜谱管理', icon: 'i-ri-book-open-line' },
  { id: 'ingredients', name: '食材管理', icon: 'i-ri-leaf-line' },
  { id: 'users', name: '用户管理', icon: 'i-ri-user-3-line' },
  { id: 'logs', name: '操作日志', icon: 'i-ri-history-line' },
  { id: 'submissions', name: '投稿审核', icon: 'i-ri-quill-pen-line' },
]

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

const admin = useAdminApi()
const { user, refresh, logout: logoutUser } = useAuth()
const { openAuthModal } = useAuthModal()
const router = useRouter()

const active = ref<ModuleId>('overview')
const authState = ref<AuthState>('checking')
const toast = ref<{ message: string, type: 'ok' | 'error' } | null>(null)

const overview = ref<AdminOverview | null>(null)
const audit = ref<{ ok: boolean, issues: Array<{ level: string, message: string, target: string }> } | null>(null)
const auditLoading = ref(false)
const cleanupLoading = ref(false)

const recipeCategories = ref<AdminCategory[]>([])
const recipes = ref<AdminRecipeSummary[]>([])
const recipesLoading = ref(false)
const recipeFilter = reactive({ category: '', keyword: '' })

const ingredientCategories = ref<AdminCategory[]>([])
const ingredients = ref<AdminIngredient[]>([])
const ingredientsLoading = ref(false)
const ingredientFilter = reactive({ category: '', keyword: '' })
const ingredientLibrary = ref<Array<{ id: string, name: string, category: string }>>([])

const users = ref<AdminUser[]>([])
const userSummary = ref<AdminUserSummary | null>(null)
const usersLoading = ref(false)
const userFilter = reactive({ keyword: '', state: '' as '' | 'online' | 'offline' })

const OP_LOG_LIMIT = 30
const opLogs = ref<AdminAuditEntry[]>([])
const opLogPage = ref<AdminAuditPage | null>(null)
const opLogsLoading = ref(false)
const opLogFilter = reactive({ category: '' as '' | AdminAuditCategory, keyword: '', days: 7 as number })
let opLogTimer: number | undefined

const submissions = ref<AdminSubmission[]>([])
const submissionsLoading = ref(false)
const submissionFilter = ref<'pending' | 'all'>('pending')
const submissionPendingId = ref('')

const pendingSubmissions = computed(() =>
  submissions.value.filter((item: AdminSubmission) => item.status === 'pending'),
)
const filteredSubmissions = computed(() =>
  submissionFilter.value === 'pending' ? pendingSubmissions.value : submissions.value,
)

const maxRecipeCount = computed(() => Math.max(1, ...(overview.value?.recipesPerCategory ?? []).map((item: { count: number }) => item.count)))
const maxIngredientCount = computed(() => Math.max(1, ...(overview.value?.ingredientsPerCategory ?? []).map((item: { count: number }) => item.count)))

const overviewCards = computed(() => {
  const data = overview.value
  if (!data) return []
  return [
    { label: '菜谱总数', value: data.recipes, hint: `${data.categories} 个分类` },
    { label: '食材总数', value: data.ingredients, hint: `${data.ingredientCategories} 个分类` },
    { label: '数据体检', value: data.auditOk ? '通过' : `${data.issues} 项`, hint: data.auditOk ? '引用全部有效' : '建议检查' },
    { label: '权限', value: '仅管理员', hint: '按账号角色授权' },
  ]
})

const ingredientOptions = computed(() => ingredientCategories.value
  .map((category: AdminCategory) => ({
    id: category.id,
    name: category.name,
    items: ingredientLibrary.value.filter((item: { category: string }) => item.category === category.id),
  }))
  .filter((group: { items: unknown[] }) => group.items.length))

function barWidth(count: number, max: number) {
  return `${Math.max(4, Math.round((count / max) * 100))}%`
}

function showToast(message: string, type: 'ok' | 'error' = 'ok') {
  toast.value = { message, type }
  window.setTimeout(() => { toast.value = null }, 2600)
}

function ingredientCategoryName(id: string) {
  return ingredientCategories.value.find((item: AdminCategory) => item.id === id)?.name ?? id
}

async function bootstrap() {
  authState.value = 'checking'

  // 不依赖 useAuth 的 refresh()：它在 pending 时会直接返回，
  // 与 onMounted 中的自动刷新存在竞态，会让后台误判为未登录。
  // 这里直接以后台接口为准（它本身就要求有效会话）。
  try {
    overview.value = await admin.overview()
    authState.value = 'ready'
    if (!user.value) await refresh().catch(() => {})
    // 进入后台即做一次体检，避免展示空白状态
    audit.value = await admin.audit().catch(() => null)
    await loadSubmissions().catch(() => {})
  } catch (error: unknown) {
    const status = (error as { statusCode?: number, response?: { status?: number } })?.statusCode
      ?? (error as { response?: { status?: number } })?.response?.status
    // 401 = 没登录，403 = 登录了但不是管理员，这两种要让用户看到不同的提示。
    authState.value = status === 403 ? 'forbidden' : 'denied'
  }
}

// 先完成鉴权与首次加载，再处理深链参数，避免抢在会话恢复之前执行。
onMounted(async () => {
  await bootstrap()

  const params = new URLSearchParams(window.location.search)
  const wanted = params.get('module') as ModuleId | null

  if (wanted && ['overview', 'recipes', 'ingredients', 'users', 'logs', 'submissions'].includes(wanted)) {
    await switchModule(wanted)
  }

  // 支持深链直接打开某条菜谱 / 食材的编辑抽屉
  const editRecipeId = params.get('edit')
  if (editRecipeId && authState.value === 'ready') {
    active.value = 'recipes'
    await loadRecipes()
    await editRecipe(editRecipeId)
  }

  const editIngredientId = params.get('editIngredient')
  if (editIngredientId && authState.value === 'ready') {
    active.value = 'ingredients'
    await loadIngredients()
    await editIngredient(editIngredientId)
  }
})

// 用户在其他标签页登录后再回来，自动恢复后台内容。
watch(user, (current: AuthUser | null) => {
  if (current && (authState.value === 'denied' || authState.value === 'forbidden')) bootstrap()
})

async function switchModule(id: ModuleId) {
  active.value = id

  if (id === 'overview' && !overview.value) {
    overview.value = await admin.overview().catch(() => null)
  }

  if (id === 'recipes' && !recipes.value.length) await loadRecipes()
  if (id === 'ingredients' && !ingredients.value.length) await loadIngredients()
  if (id === 'users') await loadUsers()
  if (id === 'logs') await loadOpLogs()
  if (id === 'submissions') {
    // 审核时要把「食材 id / 分类 id」翻成中文，先把两份字典读进来（失败也不影响审核）。
    if (!ingredients.value.length) await loadIngredients().catch(() => {})
    if (!recipeCategories.value.length) await loadRecipes().catch(() => {})
    await loadSubmissions()
  }
}

async function runAudit() {
  auditLoading.value = true
  try {
    audit.value = await admin.audit()
    overview.value = await admin.overview()
  } catch {
    showToast('体检失败，请确认后端已启动。', 'error')
  } finally {
    auditLoading.value = false
  }
}

async function runCleanup() {
  if (!window.confirm('清理所有账号收藏与菜单里指向已删除菜谱的记录？此操作只删失效引用，不影响正常数据。')) return

  cleanupLoading.value = true
  try {
    const response = await admin.cleanupData()
    showToast(response.message ?? '清理完成。')
    // 数量可能变化，顺手刷新概览
    overview.value = await admin.overview()
    if (active.value === 'users') await loadUsers()
  } catch {
    showToast('清理失败，请稍后再试。', 'error')
  } finally {
    cleanupLoading.value = false
  }
}

/* ---------- 菜谱 ---------- */
async function loadRecipes() {
  recipesLoading.value = true
  try {
    const response = await admin.recipes({
      category: recipeFilter.category,
      keyword: recipeFilter.keyword,
    })
    recipes.value = response.data
    recipeCategories.value = response.categories
  } catch {
    showToast('菜谱加载失败。', 'error')
  } finally {
    recipesLoading.value = false
  }
}

function setRecipeCategory(id: string) {
  recipeFilter.category = id
  loadRecipes()
}

let recipeTimer = 0
function debouncedLoadRecipes() {
  window.clearTimeout(recipeTimer)
  recipeTimer = window.setTimeout(loadRecipes, 280)
}

interface RecipeFormState {
  open: boolean
  isNew: boolean
  saving: boolean
  error: string
  form: AdminRecipe
}

const emptyRecipe = (): AdminRecipe => ({
  id: '',
  name: '',
  category: 'home',
  difficulty: 'easy',
  time: 20,
  servings: 2,
  taste: '',
  summary: '',
  ingredients: [],
  steps: [''],
  tips: [],
})

const recipeEditor = reactive<RecipeFormState>({
  open: false,
  isNew: true,
  saving: false,
  error: '',
  form: emptyRecipe(),
})

async function ensureIngredientLibrary() {
  if (ingredientLibrary.value.length) return

  const response = await admin.ingredients({ category: '', keyword: '' })
  ingredientCategories.value = response.categories
  ingredientLibrary.value = response.data.map(item => ({ id: item.id, name: item.name, category: item.category }))
}

async function startCreateRecipe() {
  await ensureIngredientLibrary()
  recipeEditor.isNew = true
  recipeEditor.error = ''
  recipeEditor.form = emptyRecipe()
  recipeEditor.form.category = recipeFilter.category || recipeCategories.value[0]?.id || 'home'
  recipeEditor.form.ingredients = [{ id: '', amount: '', role: 'main' }]
  recipeEditor.open = true
}

async function editRecipe(id: string) {
  try {
    await ensureIngredientLibrary()
    const response = await admin.recipe(id)
    recipeCategories.value = response.categories
    recipeEditor.isNew = false
    recipeEditor.error = ''
    recipeEditor.form = {
      ...response.data,
      ingredients: response.data.ingredients.map(item => ({ ...item })),
      steps: response.data.steps.length ? [...response.data.steps] : [''],
      tips: [...(response.data.tips ?? [])],
    }
    recipeEditor.open = true
  } catch {
    showToast('读取菜谱失败。', 'error')
  }
}

function closeRecipeEditor() {
  recipeEditor.open = false
}

function addRecipeIngredient() {
  recipeEditor.form.ingredients.push({ id: '', amount: '', role: 'main' })
}

async function saveRecipe() {
  recipeEditor.saving = true
  recipeEditor.error = ''

  const form = recipeEditor.form
  const payload: Record<string, unknown> = {
    id: form.id,
    name: form.name,
    category: form.category,
    difficulty: form.difficulty,
    time: Number(form.time),
    servings: Number(form.servings),
    taste: form.taste,
    summary: form.summary,
    ingredients: form.ingredients
      .filter((item: AdminRecipeIngredient) => item.id && item.amount)
      .map((item: AdminRecipeIngredient) => ({ id: item.id, amount: item.amount, role: item.role })),
    steps: form.steps.filter((step: string) => step.trim() !== ''),
    tips: form.tips.filter((tip: string) => tip.trim() !== ''),
  }

  if (!recipeEditor.isNew) payload.originalId = form.id

  try {
    const result = await admin.saveRecipe(payload)
    showToast(result.message ?? '已保存。')
    recipeEditor.open = false
    await Promise.all([loadRecipes(), admin.overview().then(data => { overview.value = data })])
  } catch (error: unknown) {
    const detail = (error as { data?: { message?: string, errors?: Record<string, string> } })?.data
    recipeEditor.error = detail?.errors
      ? Object.values(detail.errors).join(' ')
      : (detail?.message ?? '保存失败，请检查表单。')
  } finally {
    recipeEditor.saving = false
  }
}

async function removeRecipe(item: AdminRecipeSummary) {
  if (!window.confirm(`确定删除「${item.name}」？此操作会直接修改数据文件。`)) return

  try {
    await admin.deleteRecipe(item.id)
    showToast('已删除。')
    await loadRecipes()
    overview.value = await admin.overview().catch(() => overview.value)
  } catch {
    showToast('删除失败。', 'error')
  }
}

/* ---------- 食材 ---------- */
async function loadIngredients() {
  ingredientsLoading.value = true
  try {
    const response = await admin.ingredients({
      category: ingredientFilter.category,
      keyword: ingredientFilter.keyword,
    })
    ingredients.value = response.data
    ingredientCategories.value = response.categories
  } catch {
    showToast('食材加载失败。', 'error')
  } finally {
    ingredientsLoading.value = false
  }
}

function setIngredientCategory(id: string) {
  ingredientFilter.category = id
  loadIngredients()
}

let ingredientTimer = 0
function debouncedLoadIngredients() {
  window.clearTimeout(ingredientTimer)
  ingredientTimer = window.setTimeout(loadIngredients, 280)
}

interface IngredientFormState {
  open: boolean
  isNew: boolean
  saving: boolean
  error: string
  usedBy: Array<{ id: string, name: string, amount: string, role: string }>
  form: AdminIngredient
}

const emptyIngredient = (): AdminIngredient => ({
  id: '',
  name: '',
  category: 'veg',
  season: '',
  storage: '',
  pick: '',
})

const ingredientEditor = reactive<IngredientFormState>({
  open: false,
  isNew: true,
  saving: false,
  error: '',
  usedBy: [],
  form: emptyIngredient(),
})

function startCreateIngredient() {
  ingredientEditor.isNew = true
  ingredientEditor.error = ''
  ingredientEditor.usedBy = []
  ingredientEditor.form = emptyIngredient()
  ingredientEditor.form.category = ingredientFilter.category || ingredientCategories.value[0]?.id || 'veg'
  ingredientEditor.open = true
}

async function editIngredient(id: string) {
  try {
    const response = await admin.ingredient(id)
    ingredientCategories.value = response.categories
    ingredientEditor.isNew = false
    ingredientEditor.error = ''
    ingredientEditor.usedBy = response.usedBy
    ingredientEditor.form = { ...response.data }
    ingredientEditor.open = true
  } catch {
    showToast('读取食材失败。', 'error')
  }
}

function closeIngredientEditor() {
  ingredientEditor.open = false
}

async function saveIngredient() {
  ingredientEditor.saving = true
  ingredientEditor.error = ''

  const form = ingredientEditor.form
  const payload: Record<string, unknown> = {
    id: form.id,
    name: form.name,
    category: form.category,
    season: form.season,
    storage: form.storage,
    pick: form.pick,
  }

  if (!ingredientEditor.isNew) payload.originalId = form.id

  try {
    const result = await admin.saveIngredient(payload)
    showToast(result.message ?? '已保存。')
    ingredientEditor.open = false
    ingredientLibrary.value = []
    await Promise.all([loadIngredients(), admin.overview().then(data => { overview.value = data })])
  } catch (error: unknown) {
    const detail = (error as { data?: { message?: string, errors?: Record<string, string> } })?.data
    ingredientEditor.error = detail?.errors
      ? Object.values(detail.errors).join(' ')
      : (detail?.message ?? '保存失败，请检查表单。')
  } finally {
    ingredientEditor.saving = false
  }
}

async function removeIngredient(item: AdminIngredient) {
  if ((item.usedBy ?? 0) > 0) {
    showToast(`「${item.name}」仍被 ${item.usedBy} 道菜谱使用，请先在菜谱中移除。`, 'error')
    return
  }

  if (!window.confirm(`确定删除食材「${item.name}」？`)) return

  try {
    await admin.deleteIngredient(item.id)
    showToast('已删除。')
    ingredientLibrary.value = []
    await loadIngredients()
    overview.value = await admin.overview().catch(() => overview.value)
  } catch {
    showToast('删除失败。', 'error')
  }
}

/* ---------- 用户管理 ---------- */
function userState(item: AdminUser) {
  if (item.isSelf) return '当前账号'
  return item.online ? '在线' : '离线'
}

// 只读取该账号会话文件的修改时间，用于推断最近活动。
function lastSeenText(value: string | null): string {
  if (!value) return '无记录'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return '无记录'

  const diffMinutes = Math.floor((Date.now() - date.getTime()) / 60000)

  if (diffMinutes < 1) return '刚刚'
  if (diffMinutes < 60) return `${diffMinutes} 分钟前`
  if (diffMinutes < 1440) return `${Math.floor(diffMinutes / 60)} 小时前`

  return `${Math.floor(diffMinutes / 1440)} 天前`
}

function joinedText(value: string): string {
  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : new Intl.DateTimeFormat('zh-CN', { dateStyle: 'medium' }).format(date)
}

// 偏好由前台 profile.php 维护，这里只读展示。
function preferenceText(item: AdminUser): string {
  const parts: string[] = []

  if (item.preferences?.taste) parts.push(item.preferences.taste)

  if (item.preferences?.maxTime) parts.push(`${item.preferences.maxTime} 分钟内`)

  return parts.join(' · ')
}

async function loadUsers() {
  usersLoading.value = true

  try {
    // 关键词为“在线/离线”时后端按状态筛选，其余按用户名与昵称匹配。
    const query: Record<string, string> = {}

    if (userFilter.state === 'online') query.keyword = '在线'
    else if (userFilter.state === 'offline') query.keyword = '离线'
    else if (userFilter.keyword) query.keyword = userFilter.keyword

    const response = await admin.users(query)
    users.value = response.data
    userSummary.value = response.summary
  } catch {
    showToast('读取账号列表失败。', 'error')
  } finally {
    usersLoading.value = false
  }
}

async function loadSubmissions() {
  submissionsLoading.value = true

  try {
    const response = await admin.submissions()
    submissions.value = response.data
  } catch {
    showToast('读取投稿列表失败。', 'error')
  } finally {
    submissionsLoading.value = false
  }
}

function submissionStatus(status: AdminSubmission['status']): string {
  if (status === 'approved') return '已收录'
  if (status === 'rejected') return '已退回'
  return '待审核'
}

function submissionCategoryName(id: string): string {
  return recipeCategories.value.find((category: AdminCategory) => category.id === id)?.name ?? id
}

function ingredientName(id: string): string {
  return ingredients.value.find((item: AdminIngredient) => item.id === id)?.name ?? id
}

async function approveSubmission(item: AdminSubmission, force = false) {
  if (!force && !window.confirm(`确认收录「${item.recipe.name}」到菜谱库？`)) return

  submissionPendingId.value = item.id

  try {
    const response = await admin.approveSubmission(item.id, force)
    const dropped = response.data?.droppedIngredients ?? []
    showToast(
      dropped.length
        ? `已收录为菜谱：${response.data.recipeId}，其中 ${dropped.length} 种已下架食材被自动去掉。`
        : `已收录为菜谱：${response.data.recipeId}`,
    )
    await Promise.all([loadSubmissions(), loadRecipes().catch(() => {})])
    overview.value = await admin.overview().catch(() => overview.value)
  } catch (error: unknown) {
    const payload = (error as {
      statusCode?: number
      data?: { message?: string, errors?: Record<string, string>, data?: { duplicateRecipeId?: string } }
    })
    const status = payload?.statusCode
    const message = payload?.data?.message
    const duplicate = payload?.data?.data?.duplicateRecipeId

    // 同名菜谱：由管理员再确认一次才强制收录第二份。
    if (status === 409 && duplicate) {
      if (window.confirm(`${message}\n\n点「确定」仍然再收录一份；点「取消」先退回投稿，让作者改个名字。`)) {
        submissionPendingId.value = ''
        await approveSubmission(item, true)
      }
      return
    }

    // 投稿放久了、食材或分类被删：把具体原因一次说清楚，别只给个「失败」。
    const details = payload?.data?.errors
    if (status === 422 && details) {
      showToast(`${message ?? '投稿内容已失效。'} ${Object.values(details).join('；')}`, 'error')
      return
    }

    showToast(typeof message === 'string' ? message : '收录失败，请稍后再试。', 'error')
  } finally {
    submissionPendingId.value = ''
  }
}

async function rejectSubmission(item: AdminSubmission) {
  const note = window.prompt('退回原因（会显示给投稿人）', '请补充更清楚的食材用量或步骤。')
  if (note === null) return

  try {
    await admin.rejectSubmission(item.id, note)
    showToast('投稿已退回。')
    await loadSubmissions()
  } catch (error: unknown) {
    const message = (error as { data?: { message?: string } })?.data?.message
    showToast(typeof message === 'string' ? message : '退回失败，请稍后再试。', 'error')
  }
}

function setUserState(state: '' | 'online' | 'offline') {
  userFilter.state = state
  userFilter.keyword = ''
  loadUsers()
}

let userTimer = 0
function debouncedLoadUsers() {
  window.clearTimeout(userTimer)
  userTimer = window.setTimeout(loadUsers, 280)
}

/* ---------- 操作日志 ---------- */
const opLogRanges = [
  { days: 1, label: '近 24 小时' },
  { days: 7, label: '近 7 天' },
  { days: 30, label: '近 30 天' },
  { days: 0, label: '全部' },
]

const opLogCategoryFacets = computed(() => opLogPage.value?.facets.categories ?? [])

function opLogQuery(offset = 0): Record<string, string> {
  return {
    category: opLogFilter.category,
    keyword: opLogFilter.keyword,
    days: String(opLogFilter.days),
    limit: String(OP_LOG_LIMIT),
    offset: String(offset),
  }
}

async function loadOpLogs() {
  opLogsLoading.value = true

  try {
    const response = await admin.auditLog(opLogQuery(0))
    opLogs.value = response.data.items
    opLogPage.value = response.data
  } catch {
    showToast('读取操作日志失败。', 'error')
  } finally {
    opLogsLoading.value = false
  }
}

async function loadMoreOpLogs() {
  if (opLogsLoading.value) return
  opLogsLoading.value = true

  try {
    const response = await admin.auditLog(opLogQuery(opLogs.value.length))
    opLogs.value = [...opLogs.value, ...response.data.items]
    opLogPage.value = response.data
  } catch {
    showToast('加载更多失败。', 'error')
  } finally {
    opLogsLoading.value = false
  }
}

function setOpLogCategory(category: '' | AdminAuditCategory) {
  opLogFilter.category = category
  loadOpLogs()
}

function setOpLogDays(days: number) {
  opLogFilter.days = days
  loadOpLogs()
}

function debouncedLoadOpLogs() {
  window.clearTimeout(opLogTimer)
  opLogTimer = window.setTimeout(loadOpLogs, 280)
}

function auditTime(value: string): string {
  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return '—'

  const time = new Intl.DateTimeFormat('zh-CN', { hour: '2-digit', minute: '2-digit', hour12: false }).format(date)
  const now = new Date()
  const sameDay = date.getFullYear() === now.getFullYear()
    && date.getMonth() === now.getMonth()
    && date.getDate() === now.getDate()

  if (sameDay) return `今天 ${time}`

  return `${new Intl.DateTimeFormat('zh-CN', { month: '2-digit', day: '2-digit' }).format(date)} ${time}`
}

interface UserFormState {
  open: boolean
  isNew: boolean
  saving: boolean
  error: string
  form: { id: string, username: string, displayName: string, password: string, role: 'admin' | 'user' }
}

const userEditor = reactive<UserFormState>({
  open: false,
  isNew: true,
  saving: false,
  error: '',
  form: { id: '', username: '', displayName: '', password: '', role: 'user' },
})

function startCreateUser() {
  userEditor.isNew = true
  userEditor.error = ''
  userEditor.form = { id: '', username: '', displayName: '', password: '', role: 'user' }
  userEditor.open = true
}

function editUser(item: AdminUser) {
  userEditor.isNew = false
  userEditor.error = ''
  userEditor.form = {
    id: item.id,
    username: item.username,
    displayName: item.displayName,
    password: '',
    role: item.role,
  }
  userEditor.open = true
}

function closeUserEditor() {
  userEditor.open = false
}

async function saveUser() {
  const form = userEditor.form

  if (userEditor.isNew && form.password.length < 8) {
    userEditor.error = '新账号的密码至少 8 位。'
    return
  }

  userEditor.saving = true
  userEditor.error = ''

  try {
    const body: Record<string, unknown> = {
      username: form.username,
      displayName: form.displayName,
      role: form.role,
    }

    if (userEditor.isNew) body.password = form.password
    else body.id = form.id

    await admin.saveUser(body)
    showToast(userEditor.isNew ? '账号已创建。' : '账号已更新。')
    userEditor.open = false
    await loadUsers()
  } catch (error: unknown) {
    const data = (error as { data?: { message?: string } })?.data
    userEditor.error = typeof data?.message === 'string' ? data.message : '保存失败，请稍后再试。'
  } finally {
    userEditor.saving = false
  }
}

async function resetUserPassword(item: AdminUser) {
  const password = window.prompt(`给「${item.displayName}」设置新密码（至少 8 位）：`, '')

  if (password === null) return

  if (password.length < 8) {
    showToast('密码至少 8 位。', 'error')
    return
  }

  try {
    await admin.resetUserPassword(item.id, password)
    showToast('密码已重置。')
  } catch {
    showToast('重置密码失败。', 'error')
  }
}

async function removeUser(item: AdminUser) {
  if (item.isSelf) {
    showToast('不能删除当前登录的账号。', 'error')
    return
  }

  if (!window.confirm(`确定删除账号「${item.displayName}」(@${item.username})？删除后该账号会立即退出登录。`)) return

  try {
    await admin.deleteUser(item.id)
    showToast('账号已删除。')
    await loadUsers()
  } catch (error: unknown) {
    const data = (error as { data?: { message?: string } })?.data
    showToast(typeof data?.message === 'string' ? data.message : '删除失败。', 'error')
  }
}

async function logout(account: { displayName: string }) {
  await logoutUser()
  showToast(`${account.displayName} 已退出。`)
  router.push('/')
}

useHead({ title: '内容管理后台 · 食上最强' })
</script>

<style scoped>
.admin {
  --admin-radius: 14px;
  min-height: 100vh;
  background: var(--bg);
  color: var(--text);
}

/* 顶栏 */
.admin-top {
  position: sticky;
  top: 0;
  z-index: 20;
  border-bottom: 1px solid var(--line);
  background: color-mix(in srgb, var(--bg) 88%, transparent);
  backdrop-filter: blur(14px);
}

.admin-top-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  max-width: 1360px;
  height: 68px;
  margin: 0 auto;
  padding: 0 24px;
}

.admin-brand { display: flex; align-items: center; gap: 12px; }

.admin-mark {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 10px;
  background: var(--accent);
  color: #0b0c0a;
  font-size: 16px;
  font-weight: 800;
}

.admin-brand-text { display: flex; flex-direction: column; line-height: 1.35; }
.admin-brand-text strong { font-size: 15px; letter-spacing: 0.02em; }
.admin-brand-text span { color: var(--muted); font-size: 12px; }

.admin-top-actions { display: flex; align-items: center; gap: 10px; }

.admin-ghost {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 14px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 13px;
  text-decoration: none;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease;
}

.admin-ghost:hover { border-color: var(--accent); background: var(--surface-soft); }
.admin-ghost:disabled { opacity: 0.5; cursor: not-allowed; }

.admin-user {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 34px;
  padding: 0 12px 0 5px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--text);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.admin-avatar {
  display: grid;
  width: 24px;
  height: 24px;
  place-items: center;
  border-radius: 50%;
  background: var(--accent);
  color: #0b0c0a;
  font-size: 12px;
  font-weight: 800;
}

.admin-user-name { max-width: 92px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* 布局 */
.admin-body {
  display: grid;
  grid-template-columns: 232px minmax(0, 1fr);
  gap: 32px;
  max-width: 1360px;
  margin: 0 auto;
  padding: 32px 24px 96px;
}

.admin-side {
  position: sticky;
  top: 100px;
  align-self: start;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.admin-nav { display: flex; flex-direction: column; gap: 4px; }

.admin-nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 14px;
  border: 1px solid transparent;
  border-radius: 10px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 14px;
  text-align: left;
  cursor: pointer;
  transition: color 0.2s ease, background 0.2s ease, border-color 0.2s ease;
}

.admin-nav-item:hover { color: var(--text); background: var(--surface-soft); }

.admin-nav-item.active {
  border-color: var(--line-strong);
  background: var(--surface);
  color: var(--text);
  font-weight: 700;
}

.admin-nav-badge {
  margin-left: auto;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--accent);
  color: #0b0c0a;
  font-size: 11px;
  font-style: normal;
  font-weight: 700;
}

.admin-stat {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: var(--admin-radius);
  background: var(--surface-soft);
}

.admin-stat-row { display: flex; align-items: center; justify-content: space-between; font-size: 13px; }
.admin-stat-row span { color: var(--muted); }
.admin-stat-row strong { font-size: 15px; }
.admin-stat-row strong.ok { color: var(--accent); }
.admin-stat-row strong.warn { color: #e8a85f; }

.admin-side-note {
  margin: 0;
  padding: 0 4px;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.admin-side-note code {
  padding: 1px 5px;
  border-radius: 4px;
  background: var(--surface);
  font-size: 11px;
}

/* 主区 */
.admin-main { min-width: 0; }

.admin-cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 24px;
}

.admin-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: var(--admin-radius);
  background: var(--surface-soft);
}

.admin-card-label { color: var(--muted); font-size: 12px; letter-spacing: 0.06em; }
.admin-card-value { font-size: 28px; font-weight: 800; letter-spacing: -0.02em; }
.admin-card-hint { color: var(--muted); font-size: 12px; }

.admin-columns {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.admin-panel {
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: var(--admin-radius);
  background: var(--surface-soft);
}

.admin-panel + .admin-panel { margin-top: 0; }
.admin-columns + .admin-panel { margin-top: 0; }

.admin-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.admin-panel-title { margin: 0 0 16px; font-size: 15px; font-weight: 700; }
.admin-panel-head .admin-panel-title { margin-bottom: 0; }

.admin-bars { display: flex; flex-direction: column; gap: 12px; margin: 0; padding: 0; list-style: none; }

.admin-bars li { display: grid; grid-template-columns: 92px minmax(0, 1fr) 34px; align-items: center; gap: 12px; }
.admin-bar-label { color: var(--muted); font-size: 13px; }
.admin-bar-track { height: 6px; border-radius: 999px; background: var(--surface); overflow: hidden; }
.admin-bar-track i { display: block; height: 100%; border-radius: 999px; background: var(--accent); transition: width 0.6s ease; }
.admin-bar-value { text-align: right; font-size: 13px; font-weight: 700; }

.admin-ok {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  color: var(--accent);
  font-size: 14px;
}

.admin-issues { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; list-style: none; }

.admin-issues li {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--surface);
  font-size: 13px;
  line-height: 1.6;
}

.admin-issue-level {
  flex: none;
  padding: 1px 7px;
  border-radius: 999px;
  background: rgba(232, 168, 95, 0.18);
  color: #e8a85f;
  font-size: 11px;
  font-weight: 700;
}

.admin-issues li.error .admin-issue-level { background: rgba(232, 95, 95, 0.18); color: #e85f5f; }

/* 工具栏 */
.admin-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin-bottom: 18px;
}

.admin-chips { display: flex; flex-wrap: wrap; gap: 8px; }

.admin-chip {
  height: 32px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.admin-chip:hover { color: var(--text); border-color: var(--line-strong); }

.admin-chip.active {
  border-color: var(--accent);
  background: var(--accent);
  color: #0b0c0a;
  font-weight: 700;
}

.admin-search {
  width: 240px;
  height: 36px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 13px;
  outline: none;
}

.admin-search:focus { border-color: var(--accent); }
.admin-search::placeholder { color: var(--muted); }

/* 表格 */
.admin-table-wrap {
  overflow-x: auto;
  border: 1px solid var(--line);
  border-radius: var(--admin-radius);
  background: var(--surface-soft);
}

.admin-table { width: 100%; border-collapse: collapse; font-size: 14px; }

.admin-table th {
  padding: 13px 16px;
  border-bottom: 1px solid var(--line);
  color: var(--muted);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-align: left;
  white-space: nowrap;
}

.admin-table td { padding: 14px 16px; border-bottom: 1px solid var(--line); vertical-align: middle; }
.admin-table tbody tr:last-child td { border-bottom: 0; }
.admin-table tbody tr { transition: background 0.2s ease; }
.admin-table tbody tr:hover { background: var(--surface); }

.admin-table .num { text-align: right; white-space: nowrap; }
.admin-table td.nowrap { white-space: nowrap; }
.admin-table.wide { min-width: 720px; }
.admin-table.wide th, .admin-table.wide td { padding-left: 12px; padding-right: 12px; }
.admin-table.wide .admin-link { padding: 4px 6px; }
.admin-count-pair { display: inline-flex; align-items: baseline; gap: 4px; }
.admin-count-pair i { color: var(--muted); font-style: normal; opacity: 0.5; }
.admin-table td strong { display: block; font-weight: 600; }

.admin-id {
  display: block;
  margin-top: 3px;
  color: var(--muted);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 11px;
}

.admin-cell-clip { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.admin-badge {
  display: inline-block;
  min-width: 24px;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
  text-align: center;
}

.admin-badge.used { background: rgba(232, 168, 95, 0.16); color: #e8a85f; }
.admin-badge.online { background: color-mix(in srgb, var(--accent) 18%, transparent); color: var(--accent); }
.admin-badge.self { margin-left: 6px; background: var(--surface); color: var(--muted); font-weight: 600; }
.admin-badge.self + * { margin-left: 0; }
.admin-badge.role-admin { background: color-mix(in srgb, var(--accent) 16%, transparent); color: var(--accent); }
.admin-badge.role-user { background: var(--surface); color: var(--muted); font-weight: 600; }

/* 数据体检底部的清理入口 */
.admin-cleanup {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px dashed var(--line);
}

.admin-cleanup strong { display: block; margin-bottom: 4px; font-size: 13px; }
.admin-cleanup p { margin: 0; font-size: 12px; line-height: 1.6; }
.admin-cleanup button { flex: 0 0 auto; }
.admin-role-note { margin: -8px 0 16px; font-size: 12px; }

/* 用户管理 */
.admin-user-summary {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin: 0 0 18px;
  color: var(--muted);
  font-size: 13px;
}

.admin-user-summary strong { color: var(--text); font-weight: 700; }
.admin-user-summary strong.ok { color: var(--accent); }
.admin-user-summary .dot { opacity: 0.4; }

.admin-users-note { margin-top: 20px; }

/* 投稿审核 */
.admin-submission-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.admin-submission-card {
  display: flex;
  flex-direction: column;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface-soft);
}

.admin-submission-card header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.admin-submission-status {
  display: inline-flex;
  padding: 3px 7px;
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font-size: 10px;
}

.admin-submission-status.approved {
  background: rgba(213, 237, 139, 0.1);
  color: var(--accent);
}

.admin-submission-status.rejected {
  background: rgba(232, 95, 95, 0.1);
  color: #e88888;
}

.admin-submission-card h3 {
  margin: 8px 0 0;
  font-size: 18px;
}

.admin-submission-card header p {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 11px;
}

.admin-submission-summary {
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.admin-submission-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  margin: 14px 0 0;
  padding: 12px 0;
  border-top: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
}

.admin-submission-facts div {
  display: flex;
  align-items: baseline;
  gap: 5px;
}

.admin-submission-facts dt {
  color: var(--faint);
  font-size: 10px;
}

.admin-submission-facts dd {
  margin: 0;
  font-size: 11px;
}

.admin-submission-detail {
  margin-top: 10px;
}

.admin-submission-detail summary {
  color: var(--accent);
  font-size: 11px;
  cursor: pointer;
}

.admin-submission-detail-body {
  display: grid;
  grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
  gap: 18px;
  margin-top: 10px;
  padding: 12px;
  border-radius: 10px;
  background: var(--surface);
}

.admin-submission-detail-body ul,
.admin-submission-detail-body ol {
  display: grid;
  gap: 5px;
  margin: 0;
  padding-left: 18px;
  color: var(--muted);
  font-size: 10px;
  line-height: 1.55;
}

.admin-submission-detail-body ul {
  padding-left: 0;
  list-style: none;
}

.admin-submission-detail-body li strong {
  margin-right: 6px;
  color: var(--text);
}

.admin-submission-card footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 14px;
}

.admin-submission-reviewer {
  margin: 0;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.55;
}

.admin-submission-review {
  margin: 0;
  color: var(--muted);
  font-size: 10px;
  line-height: 1.55;
}

.admin-submission-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}

.admin-user-cell { display: flex; align-items: center; gap: 10px; }
.admin-user-meta { display: flex; flex-direction: column; min-width: 0; }
.admin-user-meta strong { display: flex; align-items: center; }
.admin-user-name-cell { display: block; }
.admin-user-bio {
  display: block;
  max-width: 220px;
  margin-top: 4px;
  overflow: hidden;
  color: var(--muted);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.admin-user-pref {
  display: block;
  margin-top: 3px;
  color: var(--accent);
  font-size: 11px;
}

.admin-count {
  display: inline-block;
  min-width: 26px;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--gold-soft, rgba(232, 168, 95, 0.16));
  color: var(--gold, #e8a85f);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  text-align: center;
}
.admin-count.zero { background: transparent; color: var(--muted); opacity: 0.5; }
.admin-count.menu {
  background: color-mix(in srgb, var(--accent) 12%, transparent);
  color: var(--accent);
}

.admin-link:disabled { opacity: 0.4; cursor: not-allowed; }
.admin-link.neutral { color: var(--muted); }
.admin-link.neutral:hover { background: var(--surface); color: var(--text); }

.admin-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; }
.admin-row-actions-wide { gap: 2px; }
.admin-row-sep {
  width: 1px;
  height: 12px;
  background: var(--line-strong);
  opacity: 0.5;
}

.admin-link {
  padding: 4px 8px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: background 0.2s ease;
}

.admin-link:hover { background: var(--surface); }
.admin-link.danger { color: #e8a85f; }

.admin-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 36px;
  padding: 0 20px;
  border: 0;
  border-radius: 999px;
  background: var(--accent);
  color: #0b0c0a;
  font: inherit;
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  transition: filter 0.2s ease;
}

.admin-primary:hover { filter: brightness(1.06); }
.admin-primary:disabled { opacity: 0.6; cursor: not-allowed; }

.admin-empty { padding: 56px 0; color: var(--muted); font-size: 14px; text-align: center; }
.admin-muted { margin: 0; color: var(--muted); font-size: 13px; }

/* 未登录 */
.admin-lock {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  max-width: 420px;
  margin: 96px auto 0;
  padding: 48px 32px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface-soft);
  text-align: center;
}

.admin-lock h1 { margin: 0; font-size: 22px; }
.admin-lock p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.7; }
.admin-lock-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 8px; }

/* 抽屉 */
.admin-drawer-mask {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: flex;
  justify-content: flex-end;
  background: rgba(6, 7, 5, 0.55);
  backdrop-filter: blur(2px);
}

.admin-drawer {
  display: flex;
  flex-direction: column;
  width: min(720px, 100%);
  height: 100%;
  background: var(--bg-elevated);
  border-left: 1px solid var(--line-strong);
  box-shadow: -20px 0 60px rgba(0, 0, 0, 0.35);
  animation: drawer-in 0.24s ease;
}

.admin-drawer.narrow { width: min(520px, 100%); }

@keyframes drawer-in {
  from { transform: translateX(28px); opacity: 0.6; }
  to { transform: none; opacity: 1; }
}

.admin-drawer-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 22px 26px;
  border-bottom: 1px solid var(--line);
}

.admin-drawer-kicker {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.admin-drawer-head h2 { margin: 0; font-size: 20px; font-weight: 800; }

.admin-icon-btn {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease;
}

.admin-icon-btn:hover { color: var(--text); border-color: var(--line-strong); }

.admin-drawer-body { flex: 1; overflow-y: auto; padding: 24px 26px; }

.admin-drawer-foot {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 26px;
  border-top: 1px solid var(--line);
  background: var(--bg-elevated);
}

.admin-alert {
  margin-bottom: 18px;
  padding: 12px 14px;
  border: 1px solid rgba(232, 95, 95, 0.35);
  border-radius: 10px;
  background: rgba(232, 95, 95, 0.1);
  color: #e88888;
  font-size: 13px;
  line-height: 1.6;
}

/* 表单 */
.admin-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }

.admin-field { display: flex; flex-direction: column; gap: 6px; }
.admin-field.full { grid-column: 1 / -1; }
.admin-field > span { color: var(--muted); font-size: 12px; letter-spacing: 0.04em; }
.admin-field > span em { color: #e8a85f; font-style: normal; }

.admin-field input,
.admin-field select,
.admin-field textarea,
.admin-ing-row input,
.admin-ing-row select,
.admin-step-row textarea,
.admin-tip-row textarea {
  width: 100%;
  padding: 9px 12px;
  border: 1px solid var(--line);
  border-radius: 9px;
  background: var(--surface-soft);
  color: var(--text);
  font: inherit;
  font-size: 13px;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s ease;
}

.admin-field input:focus,
.admin-field select:focus,
.admin-field textarea:focus,
.admin-ing-row input:focus,
.admin-ing-row select:focus,
.admin-step-row textarea:focus,
.admin-tip-row textarea:focus { border-color: var(--accent); }

.admin-field input:disabled { opacity: 0.55; cursor: not-allowed; }
.admin-field textarea { resize: vertical; line-height: 1.6; }

.admin-form-section { margin-top: 26px; padding-top: 22px; border-top: 1px solid var(--line); }

.admin-form-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.admin-form-section-head h3 { margin: 0; font-size: 14px; font-weight: 700; }

.admin-ing-row {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) 110px 30px;
  gap: 8px;
  align-items: center;
  margin-bottom: 8px;
}

.admin-step-row {
  display: grid;
  grid-template-columns: 28px minmax(0, 1fr) 30px;
  gap: 8px;
  align-items: start;
  margin-bottom: 8px;
}

.admin-step-no {
  padding-top: 9px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
}

.admin-tip-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 30px;
  gap: 8px;
  align-items: start;
  margin-bottom: 8px;
}

.admin-ref-box {
  margin-top: 22px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface-soft);
}

.admin-ref-box h3 { margin: 0 0 10px; font-size: 13px; font-weight: 700; }
.admin-ref-box ul { display: flex; flex-direction: column; gap: 8px; margin: 0 0 10px; padding: 0; list-style: none; }

.admin-ref-box li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
}

.admin-ref-box li span { color: var(--muted); font-size: 12px; }

/* 提示 */
.admin-toast {
  position: fixed;
  right: 24px;
  bottom: 24px;
  z-index: 80;
  padding: 12px 18px;
  border: 1px solid var(--line-strong);
  border-radius: 12px;
  background: var(--bg-elevated);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
  font-size: 13px;
  animation: toast-in 0.22s ease;
}

.admin-toast.ok { border-color: rgba(213, 237, 139, 0.4); color: var(--accent); }
.admin-toast.error { border-color: rgba(232, 95, 95, 0.4); color: #e88888; }

@keyframes toast-in {
  from { transform: translateY(8px); opacity: 0; }
  to { transform: none; opacity: 1; }
}

/* 响应式 */
@media (max-width: 1100px) {
  .admin-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .admin-columns { grid-template-columns: 1fr; }
  .admin-submission-list { grid-template-columns: 1fr; }
}

@media (max-width: 900px) {
  .admin-body { grid-template-columns: 1fr; gap: 20px; padding: 20px 16px 80px; }
  .admin-side { position: static; }
  .admin-nav { flex-direction: row; flex-wrap: wrap; }
  .admin-stat { display: none; }
  .admin-side-note { display: none; }
  .admin-search { width: 100%; }
  .admin-form-grid { grid-template-columns: 1fr; }
  .admin-ing-row { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .admin-table th, .admin-table td { padding: 12px; }
  .admin-submission-detail-body { grid-template-columns: 1fr; }
}

@media (max-width: 640px) {
  .admin-top-inner { padding: 0 14px; height: 60px; }
  .admin-brand-text span { display: none; }
  .admin-cards { grid-template-columns: 1fr; }
  .admin-drawer-body { padding: 18px 16px; }
  .admin-drawer-head, .admin-drawer-foot { padding-left: 16px; padding-right: 16px; }
  .admin-toast { right: 14px; left: 14px; bottom: 14px; text-align: center; }
}

@media (prefers-reduced-motion: reduce) {
  .admin-drawer, .admin-toast { animation: none; }
  .admin-bar-track i { transition: none; }
}

/* 操作日志 */
.admin-toolbar-sub { margin-top: -6px; }

.admin-chip.small { height: 28px; padding: 0 12px; font-size: 12px; }
.admin-chip em { margin-left: 6px; font-style: normal; font-size: 11px; opacity: 0.72; }

.admin-log-hint { color: var(--muted); font-size: 12px; }

.admin-log-list {
  margin: 0;
  padding: 2px 0;
  border: 1px solid var(--line);
  border-radius: var(--admin-radius);
  background: var(--surface-soft);
  list-style: none;
}

.admin-log-item {
  display: flex;
  gap: 14px;
  padding: 14px 18px;
  border-bottom: 1px solid var(--line);
  transition: background 0.2s ease;
}

.admin-log-item:last-child { border-bottom: 0; }
.admin-log-item:hover { background: var(--surface); }

.admin-log-dot {
  flex: none;
  width: 8px;
  height: 8px;
  margin-top: 7px;
  border-radius: 50%;
  background: var(--muted);
}

.admin-log-dot.recipe { background: #e8a85f; }
.admin-log-dot.ingredient { background: #7fb069; }
.admin-log-dot.user { background: #6b9bd1; }

.admin-log-body { flex: 1; min-width: 0; }

.admin-log-head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px 10px;
}

.admin-log-actor { flex: none; font-size: 13px; font-weight: 700; }
.admin-log-summary { flex: 1; min-width: 0; font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }

.admin-log-time {
  flex: none;
  color: var(--muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.admin-log-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
  color: var(--muted);
  font-size: 12px;
}

.admin-log-tag { padding: 1px 8px; border-radius: 999px; background: var(--surface); font-weight: 600; }
.admin-log-tag.recipe { color: #e8a85f; background: rgba(232, 168, 95, 0.14); }
.admin-log-tag.ingredient { color: #7fb069; background: rgba(127, 176, 105, 0.14); }
.admin-log-tag.user { color: #6b9bd1; background: rgba(107, 155, 209, 0.14); }

.admin-log-ip { font-variant-numeric: tabular-nums; }

.admin-log-changes { display: inline-flex; flex-wrap: wrap; gap: 6px; }
.admin-log-changes em {
  padding: 1px 8px;
  border-radius: 6px;
  background: var(--surface);
  color: var(--text);
  font-size: 11px;
  font-style: normal;
}

.admin-log-more { display: flex; justify-content: center; margin-top: 18px; }

@media (max-width: 640px) {
  .admin-log-item { padding: 14px 14px; gap: 10px; }
  .admin-log-time { width: 100%; }
}
</style>
