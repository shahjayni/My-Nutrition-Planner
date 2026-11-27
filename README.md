# My Central Fitness Nutrition Planner

This WordPress plugin adds an ingredient-based nutrition system for the My Central Fitness website.

## What it adds

- **Ingredients** with calories, protein, carbs and fats per 100g
- **Meal Builder** that calculates meal nutrition from selected ingredients
- **Nutrition Plans** that calculate daily average and weekly total calories and macros
- **Shopping Lists** that update from the same meals used in the nutrition plan
- **Shortcodes** for displaying plan nutrition, meal nutrition and shopping lists on the website

## Basic workflow

1. Go to **Ingredients** in WordPress.
2. Add your common foods, for example **Chicken Breast**.
3. Enter the calories, protein, carbs and fats per 100g.
4. Go to **Meals**.
5. Add a meal, for example **Chicken Rice Bowl**.
6. Select ingredients from the Ingredient Database and enter the amount used in grams/ml.
7. Save the meal. The meal calories and macros will calculate automatically.
8. Go to **Nutrition Plans**.
9. Add a plan, for example **Week 1 Fat Loss Meal Plan**.
10. Select the meals that belong in the plan and how many times each meal appears that week.
11. Save the nutrition plan. Daily average and weekly nutrition totals will calculate automatically.
12. Copy the shortcodes from the right side of the Nutrition Plan screen and paste them into a WordPress page.

## Shortcodes

### Plan nutrition

Displays daily average and weekly total calories, protein, carbs and fats.

`[mcf_plan_nutrition plan_id="123"]`

### Shopping list

Displays the automatically generated shopping list for the selected nutrition plan.

`[mcf_shopping_list plan_id="123"]`

### Meal nutrition

Displays calories, protein, carbs and fats for one meal.

`[mcf_meal_nutrition meal_id="456"]`

Replace `123` or `456` with the correct WordPress post ID. WordPress shows the exact plan shortcodes on each Nutrition Plan edit screen.

## Example

- Ingredient: Chicken Breast has 165 calories and 31g protein per 100g.
- Meal: Chicken Rice Bowl uses 150g chicken breast.
- Meal total includes 247.5 calories and 46.5g protein from chicken.
- Plan: Chicken Rice Bowl is used 3 times per week.
- Plan total includes 742.5 weekly calories and 139.5g weekly protein from chicken.
- Shopping list shows 450g/ml chicken breast.

## Accuracy notes

This plugin is designed around a single source of truth:

**Ingredient data → Meal totals → Nutrition plan totals → Shopping list**

For best accuracy, enter ingredient values from food labels, supplier data or a verified nutrition database. The plugin uses per-100g values and grams/ml amounts so meal totals can be calculated consistently.

If you use pre-packaged items or servings, convert them to the closest gram/ml value before entering the meal amount.
