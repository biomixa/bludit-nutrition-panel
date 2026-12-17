# Nutrition Panel for Bludit

A Bludit plugin that turns one line of text into a nutrition table with percent Daily Values. Made for recipe blogs and small food makers.

![Screenshot](screenshot.png)

## Use

Put this on its own line in a page:

```
[nutrition serving="1 bar" calories="180" fat="7" saturatedfat="2.5" sodium="95" carbohydrate="24" fiber="3" sugars="8" addedsugars="5" protein="6"]
```

Leave out what you don't know: only the values you type are shown.

If you have totals for the whole recipe, add `basis="recipe"` and the number of servings. The plugin divides for you:

```
[nutrition basis="recipe" servings="12" serving="1 bar" calories="2160" protein="72"]
```

| Field | Unit |
| --- | --- |
| `calories` | kcal |
| `fat`, `saturatedfat`, `transfat`, `carbohydrate`, `fiber`, `sugars`, `addedsugars`, `protein` | g |
| `cholesterol`, `sodium`, `calcium`, `iron`, `potassium` | mg |
| `vitamind` | mcg |
| `serving` | text, such as `1 bar (45 g)` |
| `title` | text above this table, instead of the one in the settings |

If a line has no amounts, or recipe totals without `servings`, it stays as text so you can see the mistake. Lines inside code blocks are never changed.

## Install

1. Download `nutrition-panel.zip` from [Releases](https://github.com/biomixa/bludit-nutrition-panel/releases) and unzip it into `bl-plugins/`.
2. In the admin, open **Plugins** and activate **Nutrition Panel**.

Settings: table title, percent Daily Value on or off, built-in style on or off.

Tested with Bludit 3.22 on PHP 8.2.

## Good to know

- Percents use the US Daily Values for adults and children 4 and older (21 CFR 101.9). Protein has no percent, because that rule needs a protein quality score.
- This is a table for web pages. It is not a compliant Nutrition Facts label for packages.
- Feeds and meta descriptions made by other plugins read the stored page, so they can show the line as you typed it.

MIT License. Made by [BIOMIXA](https://biomixa.com), a small supplement brand in Irvine, California, with AI help.
