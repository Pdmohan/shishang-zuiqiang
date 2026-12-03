/**
 * 投稿配图的地址工具。
 *
 * 后端保存时同时生成主图和缩略图，命名规则是「主图名 + -thumb + 扩展名」。
 * 列表、卡片这类小尺寸场景用缩略图，详情页才用主图，避免一屏拉十几张 1600px 大图。
 */
export function thumbUrl(url: string | null | undefined): string {
  if (!url) return ''

  // 只有投稿上传的图片才有缩略图；/images/ 下的静态素材没有这个变体，原样返回
  if (!url.startsWith('/uploads/')) return url

  const dot = url.lastIndexOf('.')
  if (dot <= 0) return url

  return `${url.slice(0, dot)}-thumb${url.slice(dot)}`
}

/**
 * 图片加载失败时退回占位（例如上传后文件被清理）。
 */
export function onImageError(event: Event): void {
  const target = event.target as HTMLImageElement | null
  if (!target) return

  target.classList.add('is-broken')
  target.removeAttribute('src')
}
