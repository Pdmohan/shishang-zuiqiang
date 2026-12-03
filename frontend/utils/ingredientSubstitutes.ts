export interface IngredientSubstitute {
  name: string
  ratio: string
  note: string
}

const substitutes: Record<string, IngredientSubstitute[]> = {
  shengchou: [
    { name: '普通酱油', ratio: '1 : 1', note: '颜色会略深，咸度接近。' },
    { name: '生抽 + 少许糖', ratio: '1 勺 + 一小撮', note: '补一点回甘，适合凉拌。' },
  ],
  laochou: [
    { name: '生抽 + 白糖', ratio: '2 : 1', note: '主要补色，少量多次加入。' },
  ],
  liaoju: [
    { name: '黄酒 / 米酒', ratio: '1 : 1', note: '去腥效果接近，香味更柔和。' },
  ],
  liaojiu: [
    { name: '黄酒 / 米酒', ratio: '1 : 1', note: '去腥效果接近，香味更柔和。' },
  ],
  xiangcu: [
    { name: '陈醋', ratio: '1 : 1', note: '酸度更强，先少放再补。' },
    { name: '柠檬汁', ratio: '1 勺 ≈ 半勺醋', note: '更适合凉拌和海鲜。' },
  ],
  baicu: [
    { name: '米醋', ratio: '1 : 1', note: '颜色略深，适合热菜。' },
    { name: '柠檬汁', ratio: '1 : 1', note: '清香更明显。' },
  ],
  haoyou: [
    { name: '生抽 + 糖', ratio: '2 勺 + 半勺', note: '鲜味和稠度会弱一些。' },
  ],
  dacong: [
    { name: '洋葱', ratio: '约 1/4 个', note: '炒香后甜味更明显。' },
    { name: '小葱', ratio: '2 根', note: '出锅前再放，香气更足。' },
  ],
  jiang: [
    { name: '姜粉', ratio: '半小勺 ≈ 2 片', note: '适合腌料和汤，香气略淡。' },
  ],
  suan: [
    { name: '蒜粉', ratio: '半小勺 ≈ 2 瓣', note: '适合腌制，爆香效果较弱。' },
  ],
  jidan: [
    { name: '嫩豆腐', ratio: '约 80 克 ≈ 1 个蛋', note: '只适合部分蒸菜或汤，不能完全替代。' },
  ],
  doufu: [
    { name: '豆干', ratio: '1 : 1', note: '口感更紧实，适合炒。' },
    { name: '嫩豆腐', ratio: '1 : 1', note: '适合汤和蒸菜。' },
  ],
  xianggu: [
    { name: '平菇 / 杏鲍菇', ratio: '1 : 1', note: '鲜味稍弱，可加一点生抽。' },
  ],
  niurou: [
    { name: '猪里脊', ratio: '1 : 1', note: '口感更嫩，炖煮时间可缩短。' },
    { name: '鸡腿肉', ratio: '1 : 1', note: '更适合快炒。' },
  ],
  fanqie: [
    { name: '番茄罐头', ratio: '1 : 1', note: '酸味更集中，糖量可略减。' },
  ],
  ningmeng: [
    { name: '白醋', ratio: '1 勺汁 ≈ 2 勺醋', note: '缺少果香，适合应急。' },
  ],
  hongdou: [
    { name: '红豆沙罐头', ratio: '按甜度调整', note: '糖量要相应减少。' },
  ],
}

export function substitutionsFor(ingredientId: string): IngredientSubstitute[] {
  return substitutes[ingredientId] ?? []
}
