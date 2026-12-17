<?php defined('BLUDIT') or die('Bludit CMS.');

/**
 * Turns [nutrition serving="1 bar" calories="180" fat="7"] in a page into a nutrition table.
 */
class pluginNutritionPanel extends Plugin
{
	private $used = false;

	public function init()
	{
		$this->dbFields = array(
			'caption' => 'Nutrition per serving',
			'percent' => true,
			'css' => true
		);
	}

	public function form()
	{
		global $L;

		$html  = '<div class="alert alert-primary" role="alert">' . $this->description() . '</div>';
		$html .= '<div><label for="jscaption">' . $L->get('Table title') . '</label>';
		$html .= '<input id="jscaption" name="caption" type="text" dir="auto" value="' . $this->getValue('caption') . '"></div>';
		$html .= $this->yesNo('percent', $L->get('Show percent Daily Value'), $L->get('US Daily Values for adults and children 4 and older'));
		$html .= $this->yesNo('css', $L->get('Use the built-in style'), $L->get('Turn off to style .nutrition-panel in your theme'));
		return $html;
	}

	private function yesNo($name, $label, $tip)
	{
		global $L;

		$on = $this->getValue($name);
		return '<div><label for="js' . $name . '">' . $label . '</label><select id="js' . $name . '" name="' . $name . '">'
			. '<option value="true" ' . ($on ? 'selected' : '') . '>' . $L->get('Yes') . '</option>'
			. '<option value="false" ' . ($on ? '' : 'selected') . '>' . $L->get('No') . '</option>'
			. '</select><span class="tip">' . $tip . '</span></div>';
	}

	public function beforeSiteLoad()
	{
		global $content, $page;

		// On a single page $page is also in $content; on the home page $content has every listed page.
		$pages = is_array($content) ? $content : array();
		if (is_object($page) && !in_array($page, $pages, true)) {
			$pages[] = $page;
		}
		foreach ($pages as $item) {
			$html = $item->content();
			if (is_string($html) && strpos($html, '[nutrition ') !== false) {
				$item->setField('content', $this->replace($html));
			}
		}
	}

	public function siteHead()
	{
		return $this->used && $this->getValue('css') ? $this->includeCSS('nutrition-panel.css') : '';
	}

	private function replace($html)
	{
		// Examples inside <pre> and <code> stay as written.
		$parts = preg_split('~(<pre\b.*?</pre>|<code\b.*?</code>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($parts === false) {
			return $html;
		}
		foreach ($parts as $i => $part) {
			if ($i % 2 === 0) {
				// A table is not allowed inside <p>, so a paragraph around the shortcode goes away.
				$part = preg_replace_callback('~<p>\s*\[nutrition ([^\[\]]*)\]\s*</p>|\[nutrition ([^\[\]]*)\]~i', array($this, 'panel'), $part);
				$parts[$i] = $part === null ? $parts[$i] : $part;
			}
		}
		return implode('', $parts);
	}

	private function panel($match)
	{
		// Editors may store quotes as &quot; or as curly quotes, and line breaks as <br>.
		$text = html_entity_decode(strip_tags($match[2] ?? $match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = str_replace(array("\u{201C}", "\u{201D}", "\u{00A0}"), array('"', '"', ' '), $text);

		preg_match_all('~([a-z]+)\s*=\s*"([^"]*)"~i', $text, $pairs, PREG_SET_ORDER);
		$values = array();
		foreach ($pairs as $pair) {
			$values[strtolower($pair[1])] = $pair[2];
		}

		// Loaded here, because Bludit creates an object of every class a plugin file declares.
		require_once $this->phpPath() . 'data.php';
		try {
			$data = new NutritionPanelData($values, ($values['basis'] ?? '') === 'recipe');
		} catch (InvalidArgumentException $e) {
			return $match[0];
		}
		// Leave the text alone when it has no amounts, so the author sees the mistake.
		if ($data->isEmpty()) {
			return $match[0];
		}

		$this->used = true;
		return $this->table($data, $values['title'] ?? $this->getValue('caption', false));
	}

	private function table($data, $caption)
	{
		$e = function ($text) {
			return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
		};
		$rows = $data->rows();
		$percent = $this->getValue('percent') && array_filter(array_column($rows, 'percent')) !== array();

		$html  = '<table class="nutrition-panel"><caption>' . $e($caption) . ($data->serving === '' ? '' : ' (' . $e($data->serving) . ')') . '</caption>';
		$html .= '<thead><tr><th scope="col">Nutrient</th><th scope="col">Amount</th>';
		$html .= $percent ? '<th scope="col"><abbr title="Percent Daily Value">% DV</abbr>*</th>' : '';
		$html .= '</tr></thead><tbody>';
		if ($data->calories !== null) {
			$html .= '<tr><th scope="row">Calories</th><td>' . NutritionPanelData::format($data->calories) . '</td>' . ($percent ? '<td></td>' : '') . '</tr>';
		}
		foreach ($rows as $row) {
			$html .= '<tr data-indent="' . $row['indent'] . '"><th scope="row">' . $e($row['label']) . '</th><td>' . $e($row['amount']) . '</td>';
			$html .= ($percent ? '<td>' . $e($row['percent']) . '</td>' : '') . '</tr>';
		}
		$html .= '</tbody>';
		$html .= $percent ? '<tfoot><tr><td colspan="3">* Percent Daily Values are based on a 2,000 calorie diet.</td></tr></tfoot>' : '';
		return $html . '</table>';
	}
}
