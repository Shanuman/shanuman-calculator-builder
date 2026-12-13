=== Shanuman Calculator Builder ===
Contributors: shanuman
Tags: calculator, calculator builder, formula calculator, cost calculator, custom calculator
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

No-code WordPress calculator builder for custom formula, dimension, quote, and unit calculators—powered by lightweight vanilla JavaScript.

== Description ==

Shanuman Calculator Builder lets you create custom calculators from the WordPress admin without writing code:

* **Custom Inputs & Section Headings:** Define numeric fields with custom variable names, units, defaults, and inline section dividers.
* **Safe Formula Engine:** Combine inputs with arithmetic (`+`, `-`, `*`, `/`, `^`), parentheses, and helper functions (`round`, `ceil`, `floor`, `min`, `max`, `abs`, `pow`, `sqrt`) evaluated safely in vanilla JS without `eval()`.
* **Dynamic Outputs & Action Controls:** Display calculated results with optional product/category links, configurable decimal precision, toggleable Calculate/Update and Reset buttons, and `px` or `%` max-width sizing.
* **Lightweight & Theme-Friendly:** Zero jQuery dependencies, responsive CSS, six auto-installed starter calculators (Mortgage, Compound Interest, GST/VAT Tax, Agency Quote, Marketing ROI, and BMI), and automatic preview support in Divi Visual Builder and the Block Editor.

== Installation ==

1. Upload `shanuman-calculator-builder.zip` via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Calculator Builder > Add New**, configure your inputs and formulas, and embed using `[shanuman_calculator id="123"]` (or `[shanuman_calculator id="123" show_title="true"]` to show the calculator title).

== Screenshots ==

1. Embedded frontend calculator with clean Steel Teal accents, Calculate & Reset controls, and instant calculated results.
2. Visual Edit Calculator builder displaying custom inputs, inline section headings, and live mathematical formulas.
3. Buttons, Controls, and Styling cards for overriding colours and setting pixel or percentage max-width.
4. All Calculators admin overview with 1-click copyable shortcodes.

== Changelog ==

= 1.0.2 =
* Expanded bundled starter templates from 3 to 6 most-requested calculators (Mortgage & Loan Repayment, Compound Interest & Savings, GST/VAT & Sales Tax, Agency Project Quote Estimator, Marketing ROI & Lead Value, and BMI & Healthy Weight) with Calculate & Reset controls enabled out of the box.
* Added a "Show Calculator Title" toggle under Buttons & Controls that automatically updates the copyable shortcode (in both the Edit Calculator sidebar and All Calculators list) between `[shanuman_calculator id="..."]` and `[shanuman_calculator id="..." show_title="true"]`, plus a 1-click Copy Shortcode button.

= 1.0.1 =
* Added automatic comma thousands-separator formatting for dollar/currency inputs and output fields while preserving full numeric precision across chained formulas.

= 1.0.0 =
* Initial release of Shanuman Calculator Builder with custom formula parser (`pow()`, `sqrt()`, `round()`, `min()`, `max()`, `abs()`, `ceil()`, `floor()`), inline section headings, optional Calculate and Reset buttons, `show_title="true"` shortcode attribute, responsive `px`/`%` max-width styling, and clean WP Admin builder cards.
