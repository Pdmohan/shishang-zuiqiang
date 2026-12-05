<template>
  <div class="page admin-shell" :data-bs-theme="resolvedTheme">
    <!-- 左侧导航（Tabler 垂直导航） -->
    <aside class="navbar navbar-vertical navbar-expand-lg admin-side" :class="{ 'admin-side-open': sideOpen }">
      <div class="container-fluid">
        <h1 class="navbar-brand navbar-brand-autodark admin-brand">
          <span class="admin-brand-mark">食</span>
          <span class="admin-brand-text">
            <strong>内容管理后台</strong>
            <small>食上最强 · 数据维护</small>
          </span>
        </h1>

        <div class="navbar-collapse" :class="{ show: sideOpen }">
          <ul class="navbar-nav pt-lg-2">
            <li
              v-for="item in modules"
              :key="item.id"
              class="nav-item"
              :class="{ active: active === item.id }"
            >
              <a
                class="nav-link"
                href="#"
                :aria-current="active === item.id ? 'page' : undefined"
                @click.prevent="switchModule(item.id)"
              >
                <span class="nav-link-icon"><UIcon :name="item.icon" size="18" /></span>
                <span class="nav-link-title">{{ item.name }}</span>
                <span v-if="item.id === 'overview' && (overview?.issues ?? 0) > 0" class="badge bg-red-lt ms-auto">{{ overview?.issues }}</span>
                <span v-if="item.id === 'submissions' && pendingSubmissions.length" class="badge bg-orange-lt ms-auto">{{ pendingSubmissions.length }}</span>
              </a>
            </li>
          </ul>

          <!-- 图标名是动态绑定的，这里静态登记一次，保证打包进客户端图标集 -->
          <span class="d-none" aria-hidden="true">
            <UIcon name="i-ri-dashboard-line" />
            <UIcon name="i-ri-book-open-line" />
            <UIcon name="i-ri-leaf-line" />
            <UIcon name="i-ri-user-3-line" />
            <UIcon name="i-ri-history-line" />
            <UIcon name="i-ri-quill-pen-line" />
            <UIcon name="i-ri-sun-line" />
            <UIcon name="i-ri-moon-line" />
            <UIcon name="i-ri-computer-line" />
            <UIcon name="i-ri-check-line" />
          </span>

          <div v-if="overview" class="admin-side-stats mt-auto">
            <div class="admin-side-stat"><span>菜谱</span><strong>{{ overview.recipes }}</strong></div>
            <div class="admin-side-stat"><span>食材</span><strong>{{ overview.ingredients }}</strong></div>
            <div class="admin-side-stat"><span>今日操作</span><strong>{{ overview.todayActions ?? 0 }}</strong></div>
            <div class="admin-side-stat">
              <span>数据体检</span>
              <strong :class="overview.auditOk ? 'text-green' : 'text-orange'">{{ overview.auditOk ? '通过' : `${overview.issues} 项` }}</strong>
            </div>
          </div>

          <p class="admin-side-note">
            数据直接写入 <code>backend/data/</code>，保存后前台刷新即可看到。
          </p>
        </div>
      </div>
    </aside>

    <div class="page-wrapper">
      <!-- 顶栏 -->
      <header class="navbar navbar-expand-lg d-print-none admin-topbar">
        <div class="container-xl">
          <button class="navbar-toggler" type="button" aria-label="展开菜单" @click="sideOpen = !sideOpen">
            <UIcon name="i-ri-menu-line" size="22" />
          </button>

          <div class="navbar-nav flex-row order-md-last ms-auto align-items-center gap-2">
            <details ref="themeMenu" class="admin-theme-menu">
              <summary class="btn btn-sm btn-outline-secondary admin-theme-trigger" :aria-label="`外观：${modeLabel}`" :title="`外观：${modeLabel}`">
                <UIcon :name="isDark ? 'i-ri-moon-line' : 'i-ri-sun-line'" size="17" />
              </summary>

              <div class="admin-theme-popover">
                <p class="admin-theme-title">外观</p>
                <button
                  v-for="option in themeOptions"
                  :key="option.value"
                  type="button"
                  class="admin-theme-option"
                  :class="{ active: mode === option.value }"
                  @click="chooseTheme(option.value)"
                >
                  <UIcon :name="option.icon" size="16" />
                  <span>{{ option.label }}</span>
                  <UIcon v-if="mode === option.value" name="i-ri-check-line" size="15" class="check" />
                </button>
                <p class="admin-theme-hint">{{ modeHint }}</p>
              </div>
            </details>
            <a class="btn btn-sm btn-outline-secondary" href="/" target="_blank" rel="noopener">
              <UIcon name="i-ri-external-link-line" size="15" />
              <span>查看前台</span>
            </a>
            <button v-if="user" type="button" class="btn btn-sm btn-ghost-secondary admin-user-btn" @click="logout(user)">
              <span class="admin-avatar">{{ user.displayName.slice(0, 1) }}</span>
              <span class="admin-user-name">{{ user.displayName }}</span>
              <UIcon name="i-ri-logout-box-r-line" size="15" />
            </button>
          </div>
        </div>
      </header>

      <div class="page-body">
        <div class="container-xl">
          <div v-if="authState === 'checking'" class="card">
            <div class="card-body text-secondary">正在检查登录状态…</div>
          </div>

          <div v-else-if="authState === 'forbidden'" class="card admin-lock">
            <div class="card-body text-center py-5">
              <div class="admin-lock-icon"><UIcon name="i-ri-shield-check-line" size="34" /></div>
              <h2 class="mt-3">没有后台权限</h2>
              <p class="text-secondary mb-4">
                当前账号<template v-if="user">（@{{ user.username }}）</template>不是管理员。
                管理员可以在「用户管理」里把账号角色改为管理员。
              </p>
              <div class="btn-list justify-content-center">
                <NuxtLink to="/" class="btn btn-primary">回首页</NuxtLink>
                <button type="button" class="btn btn-outline-secondary" @click="openAuthModal('login')">换个账号登录</button>
              </div>
            </div>
          </div>

          <div v-else-if="authState === 'denied'" class="card admin-lock">
            <div class="card-body text-center py-5">
              <div class="admin-lock-icon"><UIcon name="i-ri-lock-2-line" size="34" /></div>
              <h2 class="mt-3">需要登录</h2>
              <p class="text-secondary mb-4">后台管理沿用前台账号，请先登录再进入。</p>
              <div class="btn-list justify-content-center">
                <NuxtLink to="/" class="btn btn-primary">回首页登录</NuxtLink>
                <button type="button" class="btn btn-outline-secondary" @click="openAuthModal('login')">打开登录弹窗</button>
              </div>
            </div>
          </div>

          <template v-else>
            <!-- 概览 -->
            <section v-if="active === 'overview'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Overview</div>
                    <h2 class="page-title">数据总览</h2>
                    <div class="text-secondary mt-1">一眼看清菜谱、食材与分类的分布，并随时做一次数据体检。</div>
                  </div>
                </div>
              </div>

              <div v-if="overview" class="row row-deck row-cards">
                <div v-for="card in overviewCards" :key="card.label" class="col-6 col-lg-3">
                  <div class="card">
                    <div class="card-body">
                      <div class="subheader">{{ card.label }}</div>
                      <div class="h1 mb-2">{{ card.value }}</div>
                      <div class="text-secondary">{{ card.hint }}</div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row row-cards mt-1">
                <div class="col-lg-6">
                  <div class="card">
                    <div class="card-header">
                      <h3 class="card-title">菜谱分类分布</h3>
                    </div>
                    <div class="card-body">
                      <div v-for="item in overview?.recipesPerCategory ?? []" :key="item.id" class="admin-bar-row">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <span class="text-secondary">{{ item.name }}</span>
                          <strong>{{ item.count }}</strong>
                        </div>
                        <div class="progress progress-sm">
                          <div
                            class="progress-bar"
                            role="progressbar"
                            :style="{ width: barWidth(item.count, maxRecipeCount) }"
                            :aria-valuenow="item.count"
                            aria-valuemin="0"
                            aria-valuemax="100"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="col-lg-6">
                  <div class="card">
                    <div class="card-header">
                      <h3 class="card-title">食材分类分布</h3>
                    </div>
                    <div class="card-body">
                      <div v-for="item in overview?.ingredientsPerCategory ?? []" :key="item.id" class="admin-bar-row">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <span class="text-secondary">{{ item.name }}</span>
                          <strong>{{ item.count }}</strong>
                        </div>
                        <div class="progress progress-sm">
                          <div
                            class="progress-bar"
                            role="progressbar"
                            :style="{ width: barWidth(item.count, maxIngredientCount) }"
                            :aria-valuenow="item.count"
                            aria-valuemin="0"
                            aria-valuemax="100"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card mt-3">
                <div class="card-header">
                  <h3 class="card-title">数据体检</h3>
                  <div class="card-actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="auditLoading" @click="runAudit">
                      {{ auditLoading ? '检查中…' : '重新检查' }}
                    </button>
                  </div>
                </div>
                <div class="card-body">
                  <div v-if="audit?.ok" class="alert alert-success mb-0">
                    <div class="d-flex align-items-center gap-2">
                      <UIcon name="i-ri-shield-check-line" size="17" />
                      全部通过：没有发现失效引用或重复 id。
                    </div>
                  </div>

                  <ul v-else-if="audit?.issues.length" class="list-unstyled mb-0">
                    <li v-for="(issue, index) in audit.issues" :key="index" class="admin-issue-row">
                      <span class="badge" :class="issue.level === 'error' ? 'bg-danger' : 'bg-warning'">
                        {{ issue.level === 'error' ? '错误' : '提示' }}
                      </span>
                      <span>{{ issue.message }}</span>
                    </li>
                  </ul>

                  <p v-else class="text-secondary mb-0">尚未检查。</p>
                </div>
                <div class="card-footer d-flex flex-wrap align-items-center gap-3">
                  <div class="flex-fill">
                    <strong>清理失效引用</strong>
                    <div class="text-secondary small mt-1">
                      菜谱被删除后，个别账号的收藏或菜单里可能还留着它的 id。这里一次性清干净，后台统计才会和用户看到的一致。
                    </div>
                  </div>
                  <button type="button" class="btn btn-outline-secondary" :disabled="cleanupLoading" @click="runCleanup">
                    {{ cleanupLoading ? '清理中…' : '立即清理' }}
                  </button>
                </div>
              </div>
            </section>

            <!-- 菜谱管理 -->
            <section v-else-if="active === 'recipes'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Recipes</div>
                    <h2 class="page-title">菜谱管理</h2>
                    <div class="text-secondary mt-1">新增、修改、删除菜谱，并可从食材库挑选配料。</div>
                  </div>
                  <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-primary" @click="startCreateRecipe">
                      <UIcon name="i-ri-add-line" size="16" class="me-1" />
                      新建菜谱
                    </button>
                  </div>
                </div>
              </div>

              <div class="card">
                <div class="card-header admin-card-header">
                  <div class="btn-list">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="recipeFilter.category === '' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setRecipeCategory('')"
                    >全部</button>
                    <button
                      v-for="item in recipeCategories"
                      :key="item.id"
                      type="button"
                      class="btn btn-sm"
                      :class="recipeFilter.category === item.id ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setRecipeCategory(item.id)"
                    >{{ item.name }}</button>
                  </div>
                  <div class="ms-auto">
                    <input
                      v-model.trim="recipeFilter.keyword"
                      type="search"
                      class="form-control form-control-sm admin-search"
                      placeholder="搜索菜名 / 口味 / 简介"
                      @input="debouncedLoadRecipes"
                    >
                  </div>
                </div>

                <div v-if="recipesLoading" class="card-body text-secondary">加载中…</div>
                <div v-else-if="!recipes.length" class="card-body text-secondary">没有匹配的菜谱。</div>

                <div v-else class="table-responsive">
                  <table class="table table-vcenter card-table">
                    <thead>
                      <tr>
                        <th>菜名</th>
                        <th>分类</th>
                        <th>难度</th>
                        <th class="text-end">耗时</th>
                        <th class="text-end">食材</th>
                        <th class="text-end">步骤</th>
                        <th class="text-end">操作</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="item in recipes" :key="item.id">
                        <td>
                          <div class="admin-cell-main">{{ item.name }}</div>
                          <div class="admin-id text-secondary">{{ item.id }}</div>
                        </td>
                        <td class="text-secondary">{{ item.categoryName }}</td>
                        <td class="text-secondary">{{ difficultyText[item.difficulty] ?? item.difficulty }}</td>
                        <td class="text-end text-secondary">{{ item.time }} 分</td>
                        <td class="text-end text-secondary">{{ item.ingredientCount }}</td>
                        <td class="text-end text-secondary">{{ item.stepCount }}</td>
                        <td class="text-end">
                          <div class="btn-list justify-content-end flex-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary" @click="editRecipe(item.id)">编辑</button>
                            <button type="button" class="btn btn-sm btn-ghost-danger" @click="removeRecipe(item)">删除</button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </section>

            <!-- 食材管理 -->
            <section v-else-if="active === 'ingredients'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Ingredients</div>
                    <h2 class="page-title">食材管理</h2>
                    <div class="text-secondary mt-1">维护食材的当季、储存与挑选要点；被菜谱引用的食材不能直接删除。</div>
                  </div>
                  <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-primary" @click="startCreateIngredient">
                      <UIcon name="i-ri-add-line" size="16" class="me-1" />
                      新建食材
                    </button>
                  </div>
                </div>
              </div>

              <div class="card">
                <div class="card-header admin-card-header">
                  <div class="btn-list">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="ingredientFilter.category === '' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setIngredientCategory('')"
                    >全部</button>
                    <button
                      v-for="item in ingredientCategories"
                      :key="item.id"
                      type="button"
                      class="btn btn-sm"
                      :class="ingredientFilter.category === item.id ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setIngredientCategory(item.id)"
                    >{{ item.name }}</button>
                  </div>
                  <div class="ms-auto">
                    <input
                      v-model.trim="ingredientFilter.keyword"
                      type="search"
                      class="form-control form-control-sm admin-search"
                      placeholder="搜索食材名称 / 索引"
                      @input="debouncedLoadIngredients"
                    >
                  </div>
                </div>

                <div v-if="ingredientsLoading" class="card-body text-secondary">加载中…</div>
                <div v-else-if="!ingredients.length" class="card-body text-secondary">没有匹配的食材。</div>

                <div v-else class="table-responsive">
                  <table class="table table-vcenter card-table">
                    <thead>
                      <tr>
                        <th>食材</th>
                        <th>分类</th>
                        <th>当季</th>
                        <th class="text-end">被引用</th>
                        <th class="text-end">操作</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="item in ingredients" :key="item.id">
                        <td>
                          <div class="admin-cell-main">{{ item.name }}</div>
                          <div class="admin-id text-secondary">{{ item.id }}</div>
                        </td>
                        <td class="text-secondary">{{ ingredientCategoryName(item.category) }}</td>
                        <td class="text-secondary admin-cell-clip">{{ item.season }}</td>
                        <td class="text-end">
                          <span class="badge" :class="(item.usedBy ?? 0) > 0 ? 'bg-green-lt' : 'bg-secondary-lt'">{{ item.usedBy ?? 0 }}</span>
                        </td>
                        <td class="text-end">
                          <div class="btn-list justify-content-end flex-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary" @click="editIngredient(item.id)">编辑</button>
                            <button type="button" class="btn btn-sm btn-ghost-danger" @click="removeIngredient(item)">删除</button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </section>

            <!-- 用户管理 -->
            <section v-else-if="active === 'users'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Users</div>
                    <h2 class="page-title">用户管理</h2>
                    <div class="text-secondary mt-1">维护登录账号的昵称、用户名与密码，并查看当前在线情况。</div>
                  </div>
                  <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-primary" @click="startCreateUser">
                      <UIcon name="i-ri-user-add-line" size="16" class="me-1" />
                      新建账号
                    </button>
                  </div>
                </div>
              </div>

              <div class="card">
                <div class="card-header admin-card-header">
                  <div class="btn-list">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="userFilter.state === '' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setUserState('')"
                    >全部</button>
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="userFilter.state === 'online' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setUserState('online')"
                    >在线</button>
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="userFilter.state === 'offline' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setUserState('offline')"
                    >离线</button>
                  </div>
                  <div class="ms-auto">
                    <input
                      v-model.trim="userFilter.keyword"
                      type="search"
                      class="form-control form-control-sm admin-search"
                      placeholder="搜索用户名 / 昵称"
                      @input="debouncedLoadUsers"
                    >
                  </div>
                </div>

                <div v-if="userSummary" class="admin-summary">
                  <span>共 <strong>{{ userSummary.total }}</strong> 个账号</span>
                  <span class="admin-summary-dot">·</span>
                  <span>管理员 <strong>{{ userSummary.admins }}</strong> 个</span>
                  <span class="admin-summary-dot">·</span>
                  <span>当前在线 <strong class="text-green">{{ userSummary.online }}</strong></span>
                  <span class="admin-summary-dot">·</span>
                  <span>活动会话 <strong>{{ userSummary.sessions }}</strong> 个</span>
                </div>

                <div v-if="userSummary?.roleSource === 'whitelist'" class="alert alert-info admin-inline-alert">
                  当前用环境变量 <code>ADMIN_USERNAMES</code> 指定管理员名单，因此这里的角色标签只是展示；要按角色授权请去掉该变量。
                </div>

                <div v-if="usersLoading" class="card-body text-secondary">加载中…</div>
                <div v-else-if="!users.length" class="card-body text-secondary">没有匹配的账号。</div>

                <div v-else class="table-responsive">
                  <table class="table table-vcenter card-table">
                    <thead>
                      <tr>
                        <th>账号</th>
                        <th>用户名</th>
                        <th>状态</th>
                        <th>最近活动</th>
                        <th>加入时间</th>
                        <th class="text-end">收藏 / 菜单</th>
                        <th class="text-end">操作</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="item in users" :key="item.id">
                        <td>
                          <div class="admin-user-cell">
                            <UserAvatar :emoji="item.avatarEmoji" :color="item.avatarColor" :size="30" />
                            <div class="admin-user-meta">
                              <div class="admin-cell-main">
                                {{ item.displayName }}
                                <span v-if="item.isSelf" class="badge bg-azure-lt">本人</span>
                                <span class="badge" :class="item.role === 'admin' ? 'bg-primary-lt' : 'bg-secondary-lt'">
                                  {{ item.role === 'admin' ? '管理员' : '普通' }}
                                </span>
                              </div>
                              <div class="admin-id text-secondary">{{ item.id }}</div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <span class="admin-cell-main">@{{ item.username }}</span>
                          <div v-if="item.bio" class="admin-id text-secondary">{{ item.bio }}</div>
                        </td>
                        <td>
                          <span class="badge" :class="item.online ? 'bg-success' : 'bg-secondary-lt'">
                            {{ userState(item) }}
                          </span>
                        </td>
                        <td class="text-secondary text-nowrap">{{ lastSeenText(item.lastSeenAt) }}</td>
                        <td class="text-secondary text-nowrap">
                          {{ joinedText(item.createdAt) }}
                          <div v-if="preferenceText(item)" class="admin-id">{{ preferenceText(item) }}</div>
                        </td>
                        <td class="text-end">
                          <span class="admin-count-pair">
                            <span :class="item.favorites > 0 ? 'admin-count' : 'admin-count zero'">{{ item.favorites }}</span>
                            <i aria-hidden="true">/</i>
                            <span :class="item.menus > 0 ? 'admin-count menu' : 'admin-count zero'">{{ item.menus }}</span>
                          </span>
                        </td>
                        <td class="text-end">
                          <div class="btn-list justify-content-end flex-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary" @click="editUser(item)">编辑</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" @click="resetUserPassword(item)">重置密码</button>
                            <button
                              type="button"
                              class="btn btn-sm btn-ghost-danger"
                              :disabled="item.isSelf"
                              @click="removeUser(item)"
                            >删除</button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <p class="text-secondary small mt-3 mb-0">
                收藏与菜单都按账号保存在服务端，这里是真实数量；未登录时点的心形只存在本机，登录后会自动合并进账号。
              </p>
            </section>

            <!-- 操作日志 -->
            <section v-else-if="active === 'logs'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Activity</div>
                    <h2 class="page-title">操作日志</h2>
                    <div class="text-secondary mt-1">后台对菜谱、食材与账号的每一次改动都记在这里，出问题能追到人和时间。</div>
                  </div>
                  <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-outline-secondary" :disabled="opLogsLoading" @click="loadOpLogs()">
                      <UIcon name="i-ri-refresh-line" size="15" class="me-1" />
                      刷新
                    </button>
                  </div>
                </div>
              </div>

              <div class="card">
                <div class="card-header admin-card-header">
                  <div class="btn-list">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="opLogFilter.category === '' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setOpLogCategory('')"
                    >全部</button>
                    <button
                      v-for="item in opLogCategoryFacets"
                      :key="item.id"
                      type="button"
                      class="btn btn-sm"
                      :class="opLogFilter.category === item.id ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="setOpLogCategory(item.id)"
                    >
                      {{ item.label }}
                      <span v-if="item.count > 0" class="badge bg-primary-lt ms-1">{{ item.count }}</span>
                    </button>
                  </div>
                  <div class="ms-auto">
                    <input
                      v-model.trim="opLogFilter.keyword"
                      type="search"
                      class="form-control form-control-sm admin-search"
                      placeholder="搜索操作人 / 对象"
                      @input="debouncedLoadOpLogs"
                    >
                  </div>
                </div>

                <div class="card-header admin-card-header admin-subtoolbar">
                  <div class="btn-list">
                    <button
                      v-for="range in opLogRanges"
                      :key="range.days"
                      type="button"
                      class="btn btn-sm"
                      :class="opLogFilter.days === range.days ? 'btn-primary' : 'btn-ghost-secondary'"
                      @click="setOpLogDays(range.days)"
                    >{{ range.label }}</button>
                  </div>
                  <span class="ms-auto text-secondary small">日志按月存放，保留最近 12 个月</span>
                </div>

                <div v-if="opLogPage" class="admin-summary">
                  <span>范围内 <strong>{{ opLogPage.summary.total }}</strong> 条</span>
                  <span class="admin-summary-dot">·</span>
                  <span>今日 <strong class="text-green">{{ opLogPage.summary.today }}</strong></span>
                  <span class="admin-summary-dot">·</span>
                  <span>近 7 天 <strong>{{ opLogPage.summary.week }}</strong></span>
                  <span class="admin-summary-dot">·</span>
                  <span>操作人 <strong>{{ opLogPage.summary.actors }}</strong> 位</span>
                </div>

                <div v-if="opLogsLoading && !opLogs.length" class="card-body text-secondary">加载中…</div>
                <div v-else-if="!opLogs.length" class="card-body text-secondary">这段时间还没有操作记录。</div>

                <div v-else class="list-group list-group-flush admin-log-list">
                  <div v-for="entry in opLogs" :key="entry.id" class="list-group-item">
                    <div class="d-flex gap-3">
                      <span class="admin-log-dot" :class="entry.category" aria-hidden="true" />
                      <div class="flex-fill min-w-0">
                        <div class="d-flex flex-wrap align-items-baseline gap-2">
                          <strong>{{ entry.actor.displayName }}</strong>
                          <span class="text-secondary">{{ entry.summary }}</span>
                          <time class="ms-auto text-secondary small text-nowrap">{{ auditTime(entry.at) }}</time>
                        </div>
                        <div class="admin-log-meta">
                          <span class="badge" :class="entry.category === 'recipe' ? 'bg-primary-lt' : entry.category === 'ingredient' ? 'bg-green-lt' : entry.category === 'user' ? 'bg-azure-lt' : 'bg-secondary-lt'">{{ entry.categoryLabel }}</span>
                          <span v-if="entry.actor.username">@{{ entry.actor.username }}</span>
                          <span v-if="entry.ip">{{ entry.ip }}</span>
                          <span v-if="entry.changes.length" class="admin-log-changes">
                            <em v-for="field in entry.changes" :key="field">{{ field }}</em>
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div v-if="opLogPage?.hasMore" class="card-footer text-center">
                  <button type="button" class="btn btn-outline-secondary" :disabled="opLogsLoading" @click="loadMoreOpLogs">
                    {{ opLogsLoading ? '加载中…' : `加载更多（还有 ${opLogPage.total - opLogs.length} 条）` }}
                  </button>
                </div>
              </div>
            </section>

            <!-- 投稿审核 -->
            <section v-else-if="active === 'submissions'">
              <div class="page-header mb-3">
                <div class="row align-items-center">
                  <div class="col">
                    <div class="page-pretitle">Submissions</div>
                    <h2 class="page-title">投稿审核</h2>
                    <div class="text-secondary mt-1">审核用户提交的菜谱。通过后会直接写入菜谱库，退回时可以留下修改建议。</div>
                  </div>
                  <div class="col-auto ms-auto d-print-none">
                    <button type="button" class="btn btn-outline-secondary" :disabled="submissionsLoading" @click="loadSubmissions">
                      {{ submissionsLoading ? '刷新中…' : '刷新列表' }}
                    </button>
                  </div>
                </div>
              </div>

              <div class="card mb-3">
                <div class="card-header admin-card-header">
                  <div class="btn-list">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="submissionFilter === 'pending' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="submissionFilter = 'pending'"
                    >待审核 {{ pendingSubmissions.length }}</button>
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="submissionFilter === 'all' ? 'btn-primary' : 'btn-outline-secondary'"
                      @click="submissionFilter = 'all'"
                    >全部 {{ submissions.length }}</button>
                  </div>
                  <span class="ms-auto text-secondary small">通过后会自动生成不会冲突的菜谱 id</span>
                </div>
              </div>

              <div v-if="submissionsLoading" class="card">
                <div class="card-body text-secondary">加载中…</div>
              </div>
              <div v-else-if="!filteredSubmissions.length" class="card">
                <div class="card-body text-secondary">当前没有待处理的投稿。</div>
              </div>

              <div v-else class="row row-cards">
                <div v-for="item in filteredSubmissions" :key="item.id" class="col-12 col-xl-6">
                  <div class="card h-100">
                    <div class="card-header">
                      <div>
                        <span class="badge admin-submission-status" :class="item.status">{{ submissionStatus(item.status) }}</span>
                        <h3 class="card-title mt-2 mb-1">{{ item.recipe.name }}</h3>
                        <div class="text-secondary small">{{ item.authorName }} · {{ joinedText(item.createdAt) }}</div>
                      </div>
                      <div class="card-actions">
                        <span class="admin-id text-secondary">{{ item.id }}</span>
                      </div>
                    </div>

                    <div class="card-body">
                      <div v-if="item.recipe.image" class="admin-submission-photo">
                        <a :href="item.recipe.image" target="_blank" rel="noopener">
                          <img
                            :src="thumbUrl(item.recipe.image)"
                            :alt="`${item.recipe.name} 成品照片`"
                            loading="lazy"
                            @error="onImageError"
                          >
                        </a>
                      </div>

                      <p class="text-secondary">{{ item.recipe.summary }}</p>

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
                    </div>

                    <div class="card-footer">
                      <p v-if="item.reviewedBy" class="text-secondary small mb-2">
                        {{ item.status === 'approved' ? '收录人' : '退回人' }}：{{ item.reviewedBy }} · {{ joinedText(item.updatedAt) }}
                      </p>
                      <div v-if="item.reviewNote" class="alert alert-warning py-2 mb-2">
                        {{ item.reviewNote }}
                      </div>
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <NuxtLink v-if="item.recipeId" :to="`/recipes/${item.recipeId}`" target="_blank" class="btn btn-sm btn-outline-secondary">
                          查看已收录菜谱
                        </NuxtLink>
                        <div v-if="item.status === 'pending'" class="btn-list ms-auto">
                          <button type="button" class="btn btn-sm btn-outline-danger" @click="rejectSubmission(item)">退回</button>
                          <button type="button" class="btn btn-sm btn-primary" :disabled="submissionPendingId === item.id" @click="approveSubmission(item)">
                            {{ submissionPendingId === item.id ? '处理中…' : '通过并收录' }}
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          </template>
        </div>
      </div>
    </div>

    <!-- 菜谱编辑抽屉 -->
    <div v-if="recipeEditor.open" class="admin-drawer-mask" @click.self="closeRecipeEditor">
      <aside class="admin-drawer" role="dialog" aria-modal="true" aria-label="编辑菜谱">
        <header class="admin-drawer-head">
          <div>
            <p class="admin-drawer-kicker">{{ recipeEditor.isNew ? 'New recipe' : 'Edit recipe' }}</p>
            <h2>{{ recipeEditor.isNew ? '新建菜谱' : recipeEditor.form.name || '编辑菜谱' }}</h2>
          </div>
          <button type="button" class="btn btn-sm btn-ghost-secondary" aria-label="关闭" @click="closeRecipeEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="recipeEditor.error" class="alert alert-danger">{{ recipeEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field">
              <span>菜名 <em>*</em></span>
              <input v-model.trim="recipeEditor.form.name" type="text" class="form-control" placeholder="例如：西红柿炒鸡蛋">
            </label>
            <label class="admin-field">
              <span>菜谱 id <em>*</em></span>
              <input v-model.trim="recipeEditor.form.id" type="text" class="form-control" placeholder="xihongshi-chao-jidan" :disabled="!recipeEditor.isNew">
            </label>
            <label class="admin-field">
              <span>分类 <em>*</em></span>
              <select v-model="recipeEditor.form.category" class="form-select">
                <option v-for="item in recipeCategories" :key="item.id" :value="item.id">{{ item.name }}</option>
              </select>
            </label>
            <label class="admin-field">
              <span>难度 <em>*</em></span>
              <select v-model="recipeEditor.form.difficulty" class="form-select">
                <option value="easy">新手友好</option>
                <option value="medium">需要些功夫</option>
                <option value="hard">挑战进阶</option>
              </select>
            </label>
            <label class="admin-field">
              <span>耗时（分钟）<em>*</em></span>
              <input v-model.number="recipeEditor.form.time" type="number" min="1" max="600" class="form-control">
            </label>
            <label class="admin-field">
              <span>人份 <em>*</em></span>
              <input v-model.number="recipeEditor.form.servings" type="number" min="1" max="20" class="form-control">
            </label>
            <label class="admin-field full">
              <span>口味 <em>*</em></span>
              <input v-model.trim="recipeEditor.form.taste" type="text" class="form-control" placeholder="例如：酸甜、咸鲜微辣">
            </label>
            <label class="admin-field full">
              <span>简介 <em>*</em></span>
              <textarea v-model.trim="recipeEditor.form.summary" rows="2" class="form-control" placeholder="一句话说明这道菜的特点" />
            </label>
          </div>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>食材</h3>
              <button type="button" class="btn btn-sm btn-outline-secondary" @click="addRecipeIngredient">+ 添加一行</button>
            </div>
            <div v-for="(row, index) in recipeEditor.form.ingredients" :key="index" class="admin-ing-row">
              <select v-model="row.id" class="form-select">
                <option value="">选择食材</option>
                <optgroup v-for="group in ingredientOptions" :key="group.id" :label="group.name">
                  <option v-for="opt in group.items" :key="opt.id" :value="opt.id">{{ opt.name }}</option>
                </optgroup>
              </select>
              <input v-model.trim="row.amount" type="text" class="form-control" placeholder="用量，如 200 克">
              <select v-model="row.role" class="form-select">
                <option value="main">主料</option>
                <option value="seasoning">辅料/调味</option>
              </select>
              <button type="button" class="btn btn-sm btn-ghost-danger" aria-label="删除这一行" @click="recipeEditor.form.ingredients.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
            <p v-if="!recipeEditor.form.ingredients.length" class="text-secondary small mb-0">还没有食材，点击右上角添加。</p>
          </section>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>制作步骤</h3>
              <button type="button" class="btn btn-sm btn-outline-secondary" @click="recipeEditor.form.steps.push('')">+ 添加步骤</button>
            </div>
            <div v-for="(_, index) in recipeEditor.form.steps" :key="index" class="admin-step-row">
              <span class="admin-step-no">{{ String(index + 1).padStart(2, '0') }}</span>
              <textarea v-model="recipeEditor.form.steps[index]" rows="2" class="form-control" placeholder="描述这一步要做什么" />
              <button type="button" class="btn btn-sm btn-ghost-danger" aria-label="删除这一步" @click="recipeEditor.form.steps.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
            <p v-if="!recipeEditor.form.steps.length" class="text-secondary small mb-0">还没有步骤，点击右上角添加。</p>
          </section>

          <section class="admin-form-section">
            <div class="admin-form-section-head">
              <h3>小贴士</h3>
              <button type="button" class="btn btn-sm btn-outline-secondary" @click="recipeEditor.form.tips.push('')">+ 添加贴士</button>
            </div>
            <div v-for="(_, index) in recipeEditor.form.tips" :key="index" class="admin-tip-row">
              <textarea v-model="recipeEditor.form.tips[index]" rows="1" class="form-control" placeholder="可选，例如：番茄先炒出汁" />
              <button type="button" class="btn btn-sm btn-ghost-danger" aria-label="删除这条贴士" @click="recipeEditor.form.tips.splice(index, 1)">
                <UIcon name="i-ri-delete-bin-line" size="15" />
              </button>
            </div>
            <p v-if="!recipeEditor.form.tips.length" class="text-secondary small mb-0">还没有贴士，点击右上角添加。</p>
          </section>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="btn btn-outline-secondary" @click="closeRecipeEditor">取消</button>
          <button type="button" class="btn btn-primary" :disabled="recipeEditor.saving" @click="saveRecipe">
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
          <button type="button" class="btn btn-sm btn-ghost-secondary" aria-label="关闭" @click="closeIngredientEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="ingredientEditor.error" class="alert alert-danger">{{ ingredientEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field">
              <span>名称 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.name" type="text" class="form-control" placeholder="例如：番茄">
            </label>
            <label class="admin-field">
              <span>食材 id <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.id" type="text" class="form-control" placeholder="fanqie" :disabled="!ingredientEditor.isNew">
            </label>
            <label class="admin-field full">
              <span>分类 <em>*</em></span>
              <select v-model="ingredientEditor.form.category" class="form-select">
                <option v-for="item in ingredientCategories" :key="item.id" :value="item.id">{{ item.name }}</option>
              </select>
            </label>
            <label class="admin-field full">
              <span>当季 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.season" type="text" class="form-control" placeholder="例如：夏秋">
            </label>
            <label class="admin-field full">
              <span>储存 <em>*</em></span>
              <input v-model.trim="ingredientEditor.form.storage" type="text" class="form-control" placeholder="例如：常温存放，成熟后冷藏">
            </label>
            <label class="admin-field full">
              <span>挑选 <em>*</em></span>
              <textarea v-model.trim="ingredientEditor.form.pick" rows="2" class="form-control" placeholder="如何挑到好的" />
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
            <p class="text-secondary small mb-0">改名会影响 id 引用，请谨慎；删除前需先调整这些菜谱。</p>
          </div>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="btn btn-outline-secondary" @click="closeIngredientEditor">取消</button>
          <button type="button" class="btn btn-primary" :disabled="ingredientEditor.saving" @click="saveIngredient">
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
          <button type="button" class="btn btn-sm btn-ghost-secondary" aria-label="关闭" @click="closeUserEditor">
            <UIcon name="i-ri-close-line" size="18" />
          </button>
        </header>

        <div class="admin-drawer-body">
          <div v-if="userEditor.error" class="alert alert-danger">{{ userEditor.error }}</div>

          <div class="admin-form-grid">
            <label class="admin-field full">
              <span>昵称 <em>*</em></span>
              <input v-model.trim="userEditor.form.displayName" type="text" class="form-control" placeholder="2–20 个字符">
            </label>
            <label class="admin-field full">
              <span>用户名 <em>*</em></span>
              <input v-model.trim="userEditor.form.username" type="text" class="form-control" placeholder="3–24 位字母、数字或下划线">
            </label>
            <label class="admin-field full">
              <span>角色</span>
              <select v-model="userEditor.form.role" class="form-select">
                <option value="user">普通用户 · 只能使用前台</option>
                <option value="admin">管理员 · 可进入后台</option>
              </select>
            </label>
            <label v-if="userEditor.isNew" class="admin-field full">
              <span>初始密码 <em>*</em></span>
              <input v-model="userEditor.form.password" type="password" class="form-control" placeholder="至少 8 位">
            </label>
          </div>

          <div v-if="!userEditor.isNew" class="admin-ref-box">
            <h3>修改说明</h3>
            <p class="text-secondary small mb-2">
              改名只影响昵称与用户名的显示，不会改动密码。需要更换密码请回到列表使用「重置密码」。
            </p>
            <p class="text-secondary small mb-0">
              管理员可以进入后台；不允许取消自己的权限，也不允许把最后一个管理员降级。
            </p>
          </div>
        </div>

        <footer class="admin-drawer-foot">
          <button type="button" class="btn btn-outline-secondary" @click="closeUserEditor">取消</button>
          <button type="button" class="btn btn-primary" :disabled="userEditor.saving" @click="saveUser">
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
import type { AdminThemeMode } from '~/composables/useAdminTheme'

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
const sideOpen = ref(false)
const { mode, modeLabel, modeHint, resolvedTheme, isDark, setMode } = useAdminTheme()
const themeMenu = ref<HTMLDetailsElement | null>(null)

const themeOptions: Array<{ value: AdminThemeMode, label: string, icon: string }> = [
  { value: 'system', label: '跟随系统', icon: 'i-ri-computer-line' },
  { value: 'light', label: '浅色', icon: 'i-ri-sun-line' },
  { value: 'dark', label: '深色', icon: 'i-ri-moon-line' },
]

function chooseTheme(next: AdminThemeMode) {
  setMode(next)
  themeMenu.value?.removeAttribute('open')
}

function closeThemeMenuOnOutsideClick(event: MouseEvent) {
  if (!themeMenu.value?.open) return
  if (event.target instanceof Node && themeMenu.value.contains(event.target)) return
  themeMenu.value.removeAttribute('open')
}

onMounted(() => document.addEventListener('click', closeThemeMenuOnOutsideClick))
onBeforeUnmount(() => document.removeEventListener('click', closeThemeMenuOnOutsideClick))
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

useHead({
  title: '内容管理后台 · 食上最强',
  link: [
    { rel: 'stylesheet', href: '/vendor/tabler/tabler.min.css' },
  ],
})
</script>

<style scoped>
/* Tabler（Bootstrap 5）后台外壳：只覆盖必要的间距与自定义组件，其余交给模板 CSS */
.admin-shell {
  --tblr-primary: #3a7d44;
  --tblr-primary-rgb: 58, 125, 68;
  --tblr-primary-darken: #336e3c;
  --tblr-primary-lt: #eaf4ec;
  --tblr-primary-lt-rgb: 234, 244, 236;

  min-height: 100vh;
  max-width: none;
  margin: 0;
  background: var(--tblr-body-bg);
  color: var(--tblr-body-color);
}

.admin-shell[data-bs-theme='dark'] {
  --tblr-primary: #4c9a5a;
  --tblr-primary-rgb: 76, 154, 90;
  --tblr-primary-darken: #439552;
  --tblr-primary-lt: rgba(76, 154, 90, 0.18);
  /* Tabler 的 bg-primary-lt 走的是 rgb 分量，深色下必须给暗底，否则白字底同色看不清 */
  --tblr-primary-lt-rgb: 30, 54, 36;
}

/* 侧栏 */
.admin-side {
  display: flex;
  flex-direction: column;
  background: var(--tblr-bg-surface);
  border-right: var(--tblr-border-width) solid var(--tblr-border-color);
  padding-bottom: 0;
  overscroll-behavior: contain;
}

.admin-side > .container-fluid {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  justify-content: flex-start;
  flex: 1 1 auto;
  width: 100%;
  min-height: 0;
  padding: 0;
}

.admin-side .navbar-nav {
  flex-direction: column;
  flex-grow: 1;
  align-items: stretch;
}

.admin-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0;
  padding: 16px 20px;
  border: 0;
  font-size: 1rem;
  line-height: 1.3;
  text-decoration: none;
}

.admin-brand-mark {
  display: grid;
  width: 34px;
  height: 34px;
  flex: none;
  place-items: center;
  border-radius: 8px;
  background: #d5ed8b;
  color: #1b1d17;
  font-size: 16px;
  font-weight: 800;
}

.admin-brand-text { display: flex; flex-direction: column; min-width: 0; }
.admin-brand-text strong { font-size: 14px; letter-spacing: 0.01em; }
.admin-brand-text small { color: var(--tblr-secondary); font-size: 12px; }

.admin-side .navbar-collapse {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  flex: 1 1 auto;
  min-height: 0;
  padding: 0 8px 12px;
}

.admin-side .nav-link {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 10px;
  border-radius: var(--tblr-border-radius);
  color: var(--tblr-body-color);
  font-size: 13.5px;
  padding: 8px 12px;
}

.admin-side .nav-link:hover { background: var(--tblr-bg-surface-secondary); }

.admin-side .nav-item.active > .nav-link {
  background: var(--tblr-primary-lt);
  color: var(--tblr-primary);
  font-weight: 600;
}

.admin-side .nav-link-icon { display: inline-flex; flex: none; color: inherit; }
.admin-side .nav-link-title { flex: 1 1 auto; min-width: 0; }
.admin-side .badge { font-size: 12px; }

/* 深色下 -lt 徽标的文字提亮，保证数字可读 */
.admin-shell[data-bs-theme='dark'] .badge.bg-primary-lt { color: #9ad8a6 !important; }

/* Tabler 的 bg-* 只给底色不给文字色，深色下会变成灰字压彩底 */
.admin-shell .badge.bg-success,
.admin-shell .badge.bg-danger { color: #ffffff !important; }
.admin-shell .badge.bg-warning { color: #241a05 !important; }

.admin-side-stats {
  margin: 12px 4px 8px;
  padding: 10px 12px;
  border: var(--tblr-border-width) solid var(--tblr-border-color);
  border-radius: var(--tblr-border-radius-lg);
  background: var(--tblr-bg-surface-secondary);
}

.admin-side-stat {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 3px 0;
  font-size: 12.5px;
  color: var(--tblr-secondary);
}

.admin-side-stat strong { color: var(--tblr-body-color); font-size: 13px; }

.admin-side-note {
  margin: 4px 8px 0;
  color: var(--tblr-secondary);
  font-size: 12px;
  line-height: 1.6;
}

.admin-side-note code {
  padding: 1px 4px;
  border-radius: 3px;
  background: var(--tblr-bg-surface-secondary);
  color: var(--tblr-body-color);
  font-size: 12px;
}

/* 顶栏 */
.admin-topbar {
  min-height: 3.5rem;
  padding: 0;
  border-bottom: var(--tblr-border-width) solid var(--tblr-border-color);
  background: var(--tblr-bg-surface);
}

.admin-topbar .container-xl {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 3.5rem;
}

.admin-user-btn { display: inline-flex; align-items: center; gap: 8px; padding-left: 6px; }
.admin-user-name { max-width: 12ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.admin-avatar {
  display: grid;
  width: 24px;
  height: 24px;
  flex: none;
  place-items: center;
  border-radius: 50%;
  background: var(--tblr-primary-lt);
  color: var(--tblr-primary);
  font-size: 12px;
  font-weight: 700;
}

/* 页面头 */
.admin-shell .page-header { margin-bottom: 0; }
.admin-shell .page-pretitle { color: var(--tblr-secondary); font-size: 12px; letter-spacing: 0.08em; }
.admin-shell .page-title { font-size: 1.5rem; font-weight: 700; letter-spacing: -0.01em; }

/* 卡片头里的筛选条 */
.admin-card-header { flex-wrap: wrap; gap: 10px; }
.admin-subtoolbar { border-top: 0; padding-top: 0; }
.admin-card-header .btn-list { flex-wrap: wrap; gap: 6px; }

.admin-search { width: 220px; max-width: 100%; }

/* 卡片内小字 */
.admin-cell-main { font-weight: 600; line-height: 1.4; }
.admin-id { font-size: 12px; }
.admin-shell .subheader { font-size: 12px; }
.admin-shell table th { font-size: 12px; }
.admin-shell .badge { font-size: 12px; }
.admin-cell-clip { max-width: 18ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.admin-user-cell { display: flex; align-items: center; gap: 10px; }
.admin-user-meta { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.admin-user-meta .badge { margin-left: 4px; }

.admin-count-pair { display: inline-flex; align-items: baseline; gap: 5px; font-size: 13px; }
.admin-count-pair i { color: var(--tblr-secondary); font-style: normal; font-size: 12px; }
.admin-count { color: var(--tblr-body-color); font-weight: 600; }
.admin-count.menu { color: var(--tblr-primary); }
.admin-count.zero { color: var(--tblr-secondary); font-weight: 400; }

.admin-summary {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  padding: 10px 20px;
  border-bottom: var(--tblr-border-width) solid var(--tblr-border-color);
  color: var(--tblr-secondary);
  font-size: 12.5px;
}

.admin-summary strong { color: var(--tblr-body-color); }
.admin-summary-dot { opacity: 0.5; }

.admin-inline-alert { margin: 12px 20px; font-size: 12.5px; }

/* 分布条 */
.admin-bar-row + .admin-bar-row { margin-top: 14px; }
.admin-bar-row .progress { height: 8px; }
.admin-bar-row .progress-bar { background: var(--tblr-primary); }

.admin-issue-row { display: flex; align-items: flex-start; gap: 8px; padding: 5px 0; font-size: 13px; }
.admin-issue-row .badge { flex: none; margin-top: 1px; }

.admin-lock-icon {
  display: inline-grid;
  width: 64px;
  height: 64px;
  place-items: center;
  border-radius: 50%;
  background: var(--tblr-bg-surface-secondary);
  color: var(--tblr-secondary);
}

/* 操作日志 */
.admin-log-list .list-group-item { padding: 12px 20px; }
.admin-log-dot {
  width: 8px;
  height: 8px;
  flex: none;
  margin-top: 7px;
  border-radius: 50%;
  background: var(--tblr-secondary);
}

.admin-log-dot.recipe { background: #0054a6; }
.admin-log-dot.ingredient { background: #2fb344; }
.admin-log-dot.user { background: #4299e1; }
.admin-log-dot.system { background: #f76707; }

.admin-log-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 5px;
  color: var(--tblr-secondary);
  font-size: 12px;
}

.admin-log-meta .badge { color: var(--tblr-body-color); font-weight: 500; }

.admin-log-changes { display: inline-flex; flex-wrap: wrap; gap: 4px; }

.admin-log-changes em {
  padding: 1px 6px;
  border-radius: 3px;
  background: var(--tblr-bg-surface-secondary);
  color: var(--tblr-secondary);
  font-style: normal;
}

/* 投稿卡片 */
.admin-submission-photo {
  margin-bottom: 12px;
  overflow: hidden;
  border: 1px solid var(--tblr-border-color);
  border-radius: 10px;
  background: var(--tblr-bg-surface-secondary);
}

.admin-submission-photo a { display: block; }

.admin-submission-photo img {
  display: block;
  width: 100%;
  max-height: 220px;
  object-fit: cover;
}

.admin-submission-photo img.is-broken { display: none; }

.admin-submission-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 22px;
  margin: 0 0 12px;
  padding: 10px 12px;
  border-radius: var(--tblr-border-radius);
  background: var(--tblr-bg-surface-secondary);
}

.admin-submission-facts div { display: flex; align-items: baseline; gap: 6px; }
.admin-submission-facts dt { color: var(--tblr-secondary); font-weight: 400; font-size: 12px; }
.admin-submission-facts dd { margin: 0; font-size: 13px; font-weight: 600; }

.admin-submission-detail { border-top: var(--tblr-border-width) dashed var(--tblr-border-color); padding-top: 10px; }
.admin-submission-detail > summary { cursor: pointer; color: var(--tblr-primary); font-size: 12.5px; }
.admin-submission-detail-body { margin-top: 10px; font-size: 12.5px; }
.admin-submission-detail-body ul,
.admin-submission-detail-body ol { margin: 0 0 10px; padding-left: 18px; }
.admin-submission-detail-body li { margin-bottom: 4px; line-height: 1.6; }
.admin-submission-detail-body li span { margin-left: 6px; color: var(--tblr-secondary); }

.admin-submission-status.approved { background: var(--tblr-success-lt); color: #1f7a30; }
.admin-submission-status.pending { background: #fff3e0; color: #a15200; }
.admin-submission-status.rejected { background: #fdebeb; color: #a52a2a; }

/* 深色下换成半透明底 + 提亮文字，避免出现「白底胶囊」 */
.admin-shell[data-bs-theme='dark'] .admin-submission-status.approved { background: rgba(47, 179, 68, 0.18); color: #8fd99b; }
.admin-shell[data-bs-theme='dark'] .admin-submission-status.pending { background: rgba(245, 159, 0, 0.18); color: #f3c179; }
.admin-shell[data-bs-theme='dark'] .admin-submission-status.rejected { background: rgba(214, 57, 57, 0.2); color: #f08e8e; }

/* 抽屉 */
.admin-drawer-mask {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  justify-content: flex-end;
  background: rgba(4, 10, 17, 0.5);
  backdrop-filter: blur(2px);
}

.admin-drawer {
  display: flex;
  flex-direction: column;
  width: min(760px, 100%);
  height: 100%;
  background: var(--tblr-bg-surface);
  color: var(--tblr-body-color);
  box-shadow: -8px 0 40px rgba(4, 10, 17, 0.18);
  animation: admin-drawer-in 0.22s ease;
}

.admin-drawer.narrow { width: min(480px, 100%); }

@keyframes admin-drawer-in {
  from { transform: translateX(24px); opacity: 0.4; }
  to { transform: translateX(0); opacity: 1; }
}

.admin-drawer-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 20px;
  border-bottom: var(--tblr-border-width) solid var(--tblr-border-color);
}

.admin-drawer-head h2 { margin: 2px 0 0; font-size: 1.05rem; font-weight: 700; }

.admin-drawer-kicker {
  margin: 0;
  color: var(--tblr-primary);
  font-size: 12px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.admin-drawer-body { flex: 1 1 auto; overflow-y: auto; padding: 18px 20px; }

.admin-drawer-foot {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px 20px;
  border-top: var(--tblr-border-width) solid var(--tblr-border-color);
  background: var(--tblr-bg-surface-secondary);
}

.admin-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 14px;
}

.admin-field { display: flex; flex-direction: column; gap: 5px; margin: 0; }
.admin-field.full { grid-column: 1 / -1; }
.admin-field > span { color: var(--tblr-secondary); font-size: 12px; }
.admin-field > span em { color: var(--tblr-danger); font-style: normal; }

.admin-form-section {
  margin-top: 20px;
  padding-top: 16px;
  border-top: var(--tblr-border-width) solid var(--tblr-border-color);
}

.admin-form-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}

.admin-form-section-head h3 { margin: 0; font-size: 13.5px; font-weight: 700; }

.admin-ing-row {
  display: grid;
  grid-template-columns: 1.4fr 1fr 0.9fr auto;
  gap: 8px;
  align-items: center;
  margin-bottom: 8px;
}

.admin-step-row {
  display: grid;
  grid-template-columns: 28px 1fr auto;
  gap: 8px;
  align-items: start;
  margin-bottom: 8px;
}

.admin-step-no {
  display: grid;
  height: 32px;
  place-items: center;
  border-radius: var(--tblr-border-radius);
  background: var(--tblr-primary-lt);
  color: var(--tblr-primary);
  font-size: 12px;
  font-weight: 700;
}

.admin-shell[data-bs-theme='dark'] .admin-step-no { color: #a7d9af; }

.admin-tip-row { display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: start; margin-bottom: 8px; }

.admin-ref-box {
  margin-top: 16px;
  padding: 12px 14px;
  border: var(--tblr-border-width) dashed var(--tblr-border-color);
  border-radius: var(--tblr-border-radius-lg);
  background: var(--tblr-bg-surface-secondary);
}

.admin-ref-box h3 { margin: 0 0 8px; font-size: 12.5px; font-weight: 700; }
.admin-ref-box ul { margin: 0 0 8px; padding-left: 16px; font-size: 12.5px; }
.admin-ref-box li { margin-bottom: 3px; }
.admin-ref-box li span { margin-left: 6px; color: var(--tblr-secondary); }

/* 表格：末列留白，避免按钮贴边 */
.admin-shell .card-table > :not(caption) > * > *:last-child { padding-right: 1.5rem; }
.admin-shell .card-table td .btn-list { justify-content: flex-end; }

/* 行内图标按钮 */
.admin-ing-row > .btn,
.admin-step-row > .btn,
.admin-tip-row > .btn {
  width: 34px;
  height: 34px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.admin-ing-row > .btn:hover,
.admin-step-row > .btn:hover,
.admin-tip-row > .btn:hover { background: var(--tblr-bg-surface-secondary); }

/* 侧栏滚动条（Tabler 默认 scroll，会常显） */
.admin-side.navbar-vertical { overflow-y: auto !important; }

/* 顶栏外观切换 */
.admin-theme-menu { position: relative; }

.admin-theme-menu > summary {
  list-style: none;
  cursor: pointer;
}

.admin-theme-menu > summary::-webkit-details-marker { display: none; }

.admin-theme-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  padding: 0;
  color: var(--tblr-secondary);
}

.admin-theme-trigger:hover,
.admin-theme-menu[open] .admin-theme-trigger {
  color: var(--tblr-primary);
  border-color: var(--tblr-primary);
}

.admin-theme-popover {
  position: absolute;
  z-index: 60;
  top: calc(100% + 8px);
  right: 0;
  width: 214px;
  padding: 8px;
  border: var(--tblr-border-width) solid var(--tblr-border-color);
  border-radius: var(--tblr-border-radius-lg);
  background: var(--tblr-bg-surface);
  box-shadow: var(--tblr-box-shadow-lg, 0 12px 32px rgba(0, 0, 0, 0.18));
}

.admin-theme-title {
  margin: 2px 0 6px;
  padding: 0 8px;
  color: var(--tblr-secondary);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.admin-theme-option {
  display: grid;
  grid-template-columns: 18px 1fr 18px;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 34px;
  padding: 0 8px;
  border: 0;
  border-radius: var(--tblr-border-radius);
  background: transparent;
  color: var(--tblr-body-color);
  font: inherit;
  font-size: 13px;
  text-align: left;
  cursor: pointer;
}

.admin-theme-option:hover { background: var(--tblr-bg-surface-secondary); }

.admin-theme-option.active { color: var(--tblr-primary); font-weight: 600; }

.admin-theme-option .check { justify-self: end; }

.admin-theme-hint {
  margin: 6px 0 2px;
  padding: 8px 8px 0;
  border-top: var(--tblr-border-width) solid var(--tblr-border-color);
  color: var(--tblr-secondary);
  font-size: 12px;
  line-height: 1.55;
}

/* 提示条 */
.admin-toast {
  position: fixed;
  bottom: 24px;
  left: 50%;
  z-index: 1060;
  padding: 9px 18px;
  border-radius: var(--tblr-border-radius-lg);
  background: var(--tblr-dark);
  color: #fff;
  font-size: 13px;
  box-shadow: var(--tblr-shadow-card);
  transform: translateX(-50%);
}

.admin-toast.error { background: var(--tblr-danger); }

/* 响应式 */
@media (min-width: 992px) {
  .admin-side .navbar-collapse { padding-bottom: 14px; }
}

@media (max-width: 991.98px) {
  .admin-side {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    z-index: 1040;
    width: 15rem;
    max-height: 100vh;
    overflow-y: auto;
    transform: translateX(-100%);
    transition: transform 0.2s ease;
  }

  .admin-side.admin-side-open {
    transform: translateX(0);
    box-shadow: 0 0 0 100vmax rgba(4, 10, 17, 0.42);
  }

  .admin-side .navbar-collapse:not(.show) { display: none; }
  .admin-search { width: 100%; }
}

@media (max-width: 575.98px) {
  .admin-form-grid { grid-template-columns: 1fr; }
  .admin-ing-row { grid-template-columns: 1fr 1fr; }
  .admin-step-row { grid-template-columns: 22px 1fr auto; }
  .admin-drawer-body { padding: 14px; }
  .admin-drawer-head, .admin-drawer-foot { padding: 12px 14px; }
}
</style>
