// 小程序工程静态自检：本机没有微信开发者工具，先保证结构与引用不出错
const fs = require('fs')
const path = require('path')

const ROOT = path.resolve(__dirname, '..')
let pass = 0
let fail = 0

function ok(name, detail) {
  pass++
  console.log(`  PASS  ${name}${detail ? '  ' + detail : ''}`)
}
function bad(name, detail) {
  fail++
  console.log(`  FAIL  ${name}  ${detail || ''}`)
}
function check(name, fn) {
  try {
    const r = fn()
    if (r === false) bad(name, '返回 false')
    else ok(name, typeof r === 'string' ? r : '')
  } catch (e) {
    bad(name, e.message)
  }
}

function readJSON(rel) {
  return JSON.parse(fs.readFileSync(path.join(ROOT, rel), 'utf8'))
}

console.log('\n===== 小程序工程自检 =====\n')

check('app.json 可解析', () => {
  const app = readJSON('app.json')
  if (!Array.isArray(app.pages) || !app.pages.length) throw new Error('pages 为空')
  return `pages=${app.pages.length}`
})

check('每个 page 的四件套齐全', () => {
  const app = readJSON('app.json')
  const missing = []
  for (const p of app.pages) {
    for (const ext of ['.js', '.json', '.wxml', '.wxss']) {
      const f = path.join(ROOT, p + ext)
      if (!fs.existsSync(f)) missing.push(p + ext)
    }
  }
  if (missing.length) throw new Error('缺少: ' + missing.join(', '))
  return `${app.pages.length} 个页面 × 4 文件`
})

check('app.js 存在 App() 且导出 globalData', () => {
  const src = fs.readFileSync(path.join(ROOT, 'app.js'), 'utf8')
  if (!/App\s*\(/.test(src)) throw new Error('没有 App()')
  if (!/globalData/.test(src)) throw new Error('没有 globalData')
  return 'ok'
})

check('app.wxss 存在', () => {
  const f = path.join(ROOT, 'app.wxss')
  if (!fs.existsSync(f)) throw new Error('缺失')
  return `${Math.round(fs.statSync(f).size / 1024)} KB`
})

check('project.config.json 可解析', () => {
  const c = readJSON('project.config.json')
  if (c.compileType !== 'miniprogram') throw new Error('compileType 不是 miniprogram')
  return `appid=${c.appid}`
})

check('sitemap.json 可解析', () => {
  const s = readJSON('sitemap.json')
  if (!Array.isArray(s.rules)) throw new Error('rules 缺失')
  return 'ok'
})

check('web-view 只出现在主页面且绑定事件', () => {
  const wxml = fs.readFileSync(path.join(ROOT, 'pages/index/index.wxml'), 'utf8')
  const count = (wxml.match(/<web-view/g) || []).length
  if (count !== 1) throw new Error(`web-view 出现 ${count} 次，应为 1`)
  if (!/binderror=/.test(wxml)) throw new Error('web-view 没绑 binderror')
  return '1 处 + 错误绑定'
})

check('页面 JS 有地址校验与健康探测', () => {
  const js = fs.readFileSync(path.join(ROOT, 'pages/index/index.js'), 'utf8')
  if (!/https?:\\\/\\\//.test(js) && !/https?:\/\//.test(js)) throw new Error('没有 http/https 校验')
  if (!/health\.php/.test(js)) throw new Error('没有健康探测')
  if (!/getApp\(\)/.test(js)) throw new Error('没有 getApp()')
  return 'ok'
})

check('没有引用不存在的资源', () => {
  const files = []
  const walk = d => {
    for (const f of fs.readdirSync(d)) {
      const full = path.join(d, f)
      if (fs.statSync(full).isDirectory()) {
        if (f !== 'node_modules' && f !== 'scripts') walk(full)
      } else if (/\.(wxml|wxss|js|json)$/.test(f)) files.push(full)
    }
  }
  walk(ROOT)

  const missing = []
  for (const f of files) {
    const src = fs.readFileSync(f, 'utf8')
    // 找 /xxx.png 之类绝对路径引用
    for (const m of src.matchAll(/["'(](\/[\w\-./]+\.(?:png|jpg|jpeg|svg|gif))["')]/g)) {
      const rel = m[1].slice(1)
      if (!fs.existsSync(path.join(ROOT, rel))) missing.push(`${path.basename(f)} -> ${m[1]}`)
    }
  }
  if (missing.length) throw new Error(missing.join('; '))
  return `${files.length} 个文件扫描通过`
})

check('包体大小远小于 2MB 主包限制', () => {
  let total = 0
  const walk = d => {
    for (const f of fs.readdirSync(d)) {
      const full = path.join(d, f)
      if (fs.statSync(full).isDirectory()) {
        if (f !== 'node_modules' && f !== 'scripts' && f !== '.git') walk(full)
      } else {
        total += fs.statSync(full).size
      }
    }
  }
  walk(ROOT)
  const kb = Math.round(total / 1024)
  if (kb > 2048) throw new Error(`包体 ${kb} KB 超过 2MB`)
  return `${kb} KB / 2048 KB`
})

console.log(`\n结果: ${pass} 通过, ${fail} 失败\n`)
process.exit(fail ? 1 : 0)
