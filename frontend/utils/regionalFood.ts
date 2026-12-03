export interface RegionProfile {
  id: string
  title: string
  description: string
  tags: string[]
  categories: string[]
  dishes: string[]
}

interface RegionRule extends RegionProfile {
  match: string[]
}

const rules: RegionRule[] = [
  {
    id: 'sichuan',
    match: ['四川', '重庆', '成都', '绵阳', '乐山'],
    title: '川渝麻辣鲜香',
    description: '所在地口味偏麻辣鲜香，来点下饭热菜或带花椒香气的菜很应景。',
    tags: ['麻辣', '香辣', '酸辣'],
    categories: ['home', 'meat', 'cold'],
    dishes: ['麻婆豆腐', '水煮草鱼', '口水鸡', '回锅肉', '鱼香肉丝', '宫保鸡丁'],
  },
  {
    id: 'hunan',
    match: ['湖南', '长沙', '株洲', '湘潭'],
    title: '湘味香辣下饭',
    description: '香辣和酸辣是这里最熟悉的味型，配一碗热饭刚好。',
    tags: ['香辣', '酸辣', '下饭'],
    categories: ['home', 'meat', 'veg'],
    dishes: ['青椒肉丝', '宫保鸡丁', '酸辣藕片', '小炒肉'],
  },
  {
    id: 'lingnan',
    match: ['广东', '广州', '深圳', '珠海', '佛山', '香港', '澳门', '岭南'],
    title: '岭南清鲜本味',
    description: '所在地更讲究清鲜和原味，蒸菜、汤羹和清甜收尾都很合适。',
    tags: ['清鲜', '鲜', '清淡'],
    categories: ['soup', 'seafood', 'veg', 'staple'],
    dishes: ['清蒸鲈鱼', '白切鸡', '皮蛋瘦肉粥', '双皮奶', '姜撞奶', '蒜蓉粉丝蒸虾'],
  },
  {
    id: 'jiangnan',
    match: ['江苏', '浙江', '上海', '苏州', '杭州', '南京', '无锡', '宁波'],
    title: '江南清爽鲜甜',
    description: '酸甜、清鲜和一碗热汤是江南饭桌的舒服组合。',
    tags: ['酸甜', '清鲜', '清爽'],
    categories: ['home', 'soup', 'staple', 'dessert'],
    dishes: ['糖醋里脊', '葱油拌面', '扬州炒饭', '银耳莲子羹', '红烧牛肉面'],
  },
  {
    id: 'north',
    match: ['北京', '天津', '河北', '山东', '济南', '青岛', '石家庄'],
    title: '北方家常面食',
    description: '面食、酱香和扎实热菜更贴合这里的日常节奏。',
    tags: ['咸鲜', '酱香', '家常'],
    categories: ['staple', 'home', 'meat'],
    dishes: ['炸酱面', '葱油饼', '猪肉白菜煎饺', '红烧排骨', '手抓饼鸡蛋卷'],
  },
  {
    id: 'northeast',
    match: ['辽宁', '吉林', '黑龙江', '沈阳', '大连', '哈尔滨', '长春'],
    title: '东北热乎炖菜',
    description: '天气偏凉时，炖菜、饺子和热乎主食最有安全感。',
    tags: ['炖煮', '咸鲜', '热乎'],
    categories: ['meat', 'staple', 'home', 'soup'],
    dishes: ['萝卜炖牛腩', '红烧排骨', '猪肉白菜煎饺', '土豆饼', '酸菜鱼'],
  },
  {
    id: 'northwest',
    match: ['陕西', '甘肃', '宁夏', '新疆', '青海', '西安', '兰州', '乌鲁木齐'],
    title: '西北面食牛羊肉',
    description: '面食、牛羊肉和孜然香是西北餐桌的熟悉底色。',
    tags: ['面食', '咸鲜', '孜然'],
    categories: ['staple', 'meat', 'cold'],
    dishes: ['红烧牛肉面', '葱油饼', '凉拌土豆丝', '手抓饼鸡蛋卷'],
  },
  {
    id: 'southwest',
    match: ['云南', '贵州', '广西', '昆明', '贵阳', '南宁', '桂林'],
    title: '西南酸辣菌菇',
    description: '酸辣、鲜味和菌菇香气很有辨识度，适合配汤和清爽小菜。',
    tags: ['酸辣', '鲜', '菌菇'],
    categories: ['soup', 'veg', 'home', 'cold'],
    dishes: ['酸菜鱼', '酸辣汤', '凉拌木耳', '香菇炒白菜'],
  },
  {
    id: 'southeast',
    match: ['福建', '台湾', '厦门', '福州', '泉州', '台北'],
    title: '闽台风味清鲜',
    description: '海鲜、汤羹和清鲜口味是这里很舒服的组合。',
    tags: ['清鲜', '鲜', '汤'],
    categories: ['soup', 'seafood', 'staple'],
    dishes: ['清蒸鲈鱼', '番茄蛋花汤', '蒜蓉粉丝蒸虾', '海带排骨汤'],
  },
  {
    id: 'central',
    match: ['湖北', '江西', '安徽', '河南', '武汉', '长沙', '南昌', '合肥', '郑州'],
    title: '中部家常鲜香',
    description: '家常热菜、汤羹和米饭，是中部餐桌上最稳的搭配。',
    tags: ['鲜香', '家常', '汤'],
    categories: ['home', 'soup', 'staple', 'meat'],
    dishes: ['青椒肉丝', '番茄蛋花汤', '红烧排骨', '扬州炒饭'],
  },
]

const fallback: RegionProfile = {
  id: 'campus',
  title: '校园家常好味',
  description: '没有匹配到明确地方菜系，先按家常、鲜香和均衡结构来推荐。',
  tags: ['家常', '鲜香', '均衡'],
  categories: ['home', 'veg', 'soup', 'staple'],
  dishes: ['西红柿炒鸡蛋', '青椒肉丝', '番茄蛋花汤', '蒜蓉西兰花'],
}

export function regionProfileFor(region: string, country = ''): RegionProfile {
  const haystack = `${region} ${country}`
  const matched = rules.find(rule => rule.match.some(keyword => haystack.includes(keyword)))
  return matched ?? fallback
}
