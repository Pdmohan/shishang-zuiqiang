export interface RecipeTone {
  start: string
  end: string
  glow: string
}

const recipeTones: Record<string, RecipeTone> = {
  home: { start: '#5f321c', end: '#b97438', glow: '#f0b467' },
  meat: { start: '#5b241b', end: '#9f5331', glow: '#df9560' },
  seafood: { start: '#17414a', end: '#4a858b', glow: '#8ed4d2' },
  veg: { start: '#2b4821', end: '#789544', glow: '#b8da77' },
  soup: { start: '#4e3b1d', end: '#a77d43', glow: '#e6c17e' },
  cold: { start: '#23493e', end: '#5a8e75', glow: '#9ed6bb' },
  staple: { start: '#4c371f', end: '#a17540', glow: '#e0b875' },
  breakfast: { start: '#633d14', end: '#c58e39', glow: '#f6cf75' },
  dessert: { start: '#5f2c39', end: '#b06d7d', glow: '#efb2bd' },
}

const fallbackTone: RecipeTone = {
  start: '#324328',
  end: '#7e9650',
  glow: '#bedf81',
}

export function recipeTone(category = ''): RecipeTone {
  return recipeTones[category] ?? fallbackTone
}

export function recipeToneStyle(category = ''): Record<string, string> {
  const tone = recipeTone(category)

  return {
    '--tone-start': tone.start,
    '--tone-end': tone.end,
    '--tone-glow': tone.glow,
  }
}
