import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const api = process.env.CATALOG_API || 'http://127.0.0.1:8000/api'
const output = join(dirname(fileURLToPath(import.meta.url)), '..', 'public', 'data')

mkdirSync(output, { recursive: true })

async function getJson(path) {
  const response = await fetch(`${api}${path}`)
  if (!response.ok) throw new Error(`${path}: ${response.status}`)
  return response.json()
}

function save(name, value) {
  writeFileSync(join(output, name), `${JSON.stringify(value, null, 2)}\n`)
  console.log(`wrote ${name}`)
}

const recipes = await getJson('/recipes.php')
const ingredients = await getJson('/ingredients.php')
const canteens = await getJson('/canteens.php')

save('recipes.json', recipes)
save('ingredients.json', ingredients)
save('canteens.json', canteens)

const recipeDetails = {}
for (const recipe of recipes.data) {
  recipeDetails[recipe.id] = await getJson(`/recipe.php?id=${encodeURIComponent(recipe.id)}`)
}
save('recipe-details.json', recipeDetails)

const ingredientDetails = {}
for (const ingredient of ingredients.data) {
  ingredientDetails[ingredient.id] = await getJson(`/ingredient.php?id=${encodeURIComponent(ingredient.id)}`)
}
save('ingredient-details.json', ingredientDetails)
