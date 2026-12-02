<?php
/**
 * Internationalization (i18n) support for the Allsky Website.
 *
 * Translations live in "lang/<code>.json" as flat "key": "value" maps.
 * "lang/languages.json" lists the languages that are available.
 * Keys beginning with "js." are also sent to the browser where they are
 * used by "js/i18n.js"; see allsky_i18n_js_strings().
 *
 * Placeholders in the values are "{0}", "{1}", ... and are filled in by t().
 *
 * The language is chosen in this order (the first match wins):
 *	1. the "?lang=<code>" query parameter, which is also saved in a cookie
 *	2. the "allsky_lang" cookie
 *	3. the "homePage.language" setting in configuration.json ("auto" = skip)
 *	4. the browser's Accept-Language header
 *	5. "en"
 *
 * Any language that is missing a key falls back to English.
 */

// The resolved language and its strings.  Set by allsky_i18n_init().
$GLOBALS['ALLSKY_I18N'] = null;

/**
 * Return the directory that holds the translation files.
 */
function allsky_i18n_dir()
{
	return __DIR__ . DIRECTORY_SEPARATOR . 'lang';
}

/**
 * Normalize a language code: "EU", "eu_ES" and " eu " all become "eu"/"eu-es".
 * Return "" for anything that isn't a plausible code, including "auto".
 */
function allsky_i18n_clean($code)
{
	$code = strtolower(trim((string) $code));
	$code = str_replace('_', '-', $code);
	if ($code === "" || $code === "auto")
		return("");
	if (preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', $code) !== 1)
		return("");
	return($code);
}

/**
 * Return an array of code => native name, e.g. ["en" => "English", "eu" => "Euskara"].
 * "en" is always present because it is the fallback language.
 */
function allsky_i18n_available()
{
	static $languages = null;
	if ($languages !== null)
		return($languages);

	$languages = array();
	$file = allsky_i18n_dir() . DIRECTORY_SEPARATOR . 'languages.json';
	if (is_readable($file)) {
		$json = json_decode((string) file_get_contents($file), true);
		if (is_array($json)) {
			foreach ($json as $code => $name) {
				$code = allsky_i18n_clean($code);
				if ($code !== "")
					$languages[$code] = (string) $name;
			}
		}
	}
	if (! isset($languages['en']))
		$languages = array('en' => 'English') + $languages;

	return($languages);
}

/**
 * Match a requested language tag against the available languages.
 * Return the matching code, or "" if there is no match.
 * "eu-ES" falls back to "eu" if "eu-es" itself isn't available.
 */
function allsky_i18n_match($tag, $available = null)
{
	$tag = allsky_i18n_clean($tag);
	if ($tag === "")
		return("");
	if ($available === null)
		$available = allsky_i18n_available();
	if (isset($available[$tag]))
		return($tag);

	$primary = explode('-', $tag)[0];
	if (isset($available[$primary]))
		return($primary);

	return("");
}

/**
 * Return the best available language from the browser's Accept-Language header,
 * or "" if there is no match.
 */
function allsky_i18n_from_browser($available = null)
{
	if (! isset($_SERVER['HTTP_ACCEPT_LANGUAGE']))
		return("");

	$tags = array();
	foreach (explode(',', (string) $_SERVER['HTTP_ACCEPT_LANGUAGE']) as $part) {
		$bits = explode(';', $part);
		$tag = trim($bits[0]);
		$quality = 1.0;
		if (isset($bits[1]) && preg_match('/q\s*=\s*([0-9.]+)/i', $bits[1], $match) === 1)
			$quality = (float) $match[1];
		if ($tag !== "")
			$tags[] = array($quality, $tag);
	}

	// Highest quality first; usort() isn't stable, which is fine here.
	usort($tags, function ($a, $b) { return($b[0] <=> $a[0]); });

	foreach ($tags as $tag) {
		$match = allsky_i18n_match($tag[1], $available);
		if ($match !== "")
			return($match);
	}

	return("");
}

/**
 * Read "lang/<code>.json" and return an array of key => text.
 * "_"-prefixed entries (like "_meta") are ignored.
 */
function allsky_i18n_load($code)
{
	$strings = array();
	$code = allsky_i18n_clean($code);
	if ($code === "")
		return($strings);

	$file = allsky_i18n_dir() . DIRECTORY_SEPARATOR . $code . '.json';
	if (! is_readable($file))
		return($strings);

	$json = json_decode((string) file_get_contents($file), true);
	if (! is_array($json))
		return($strings);

	foreach ($json as $key => $value) {
		if (! is_string($key) || $key === "" || $key[0] === '_')
			continue;
		if (is_string($value))
			$strings[$key] = $value;
	}

	return($strings);
}

/**
 * Save the chosen language in a cookie so other pages use it too.
 * Does nothing if the headers were already sent (e.g. by an older page).
 */
function allsky_i18n_remember($code)
{
	$code = allsky_i18n_clean($code);
	if ($code === "" || headers_sent())
		return;

	$secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== "" && $_SERVER['HTTPS'] !== "off");
	setcookie('allsky_lang', $code, array(
		'expires' => time() + (365 * 24 * 60 * 60),
		'path' => '/',
		'secure' => $secure,
		'httponly' => true,
		'samesite' => 'Lax',
	));
}

/**
 * Work out which language to use and load its strings.
 * $webSettings is $webSettings_array from functions.php (or null if unavailable).
 * Return the language code; calling this more than once is harmless.
 */
function allsky_i18n_init($webSettings = null)
{
	if (isset($GLOBALS['ALLSKY_I18N']['lang']))
		return($GLOBALS['ALLSKY_I18N']['lang']);

	$available = allsky_i18n_available();

	$configured = "";
	if (is_array($webSettings) && isset($webSettings['homePage']) &&
			is_array($webSettings['homePage']) && isset($webSettings['homePage']['language']))
		$configured = allsky_i18n_clean($webSettings['homePage']['language']);

	$lang = "";
	if (isset($_GET['lang']) && $_GET['lang'] !== "") {
		$lang = allsky_i18n_match($_GET['lang'], $available);
		if ($lang !== "")
			allsky_i18n_remember($lang);
	}
	if ($lang === "" && isset($_COOKIE['allsky_lang']))
		$lang = allsky_i18n_match($_COOKIE['allsky_lang'], $available);
	if ($lang === "" && $configured !== "")
		$lang = allsky_i18n_match($configured, $available);
	if ($lang === "")
		$lang = allsky_i18n_from_browser($available);
	if ($lang === "")
		$lang = 'en';

	$strings = allsky_i18n_load($lang);
	if ($lang !== 'en')		// Missing keys fall back to English.
		$strings += allsky_i18n_load('en');

	$GLOBALS['ALLSKY_I18N'] = array(
		'lang' => $lang,
		'strings' => $strings,
	);

	return($lang);
}

/**
 * Return the language in use, e.g. "eu".  "en" if no language was resolved.
 */
function allsky_i18n_lang()
{
	if (! isset($GLOBALS['ALLSKY_I18N']['lang']))
		allsky_i18n_init();
	return($GLOBALS['ALLSKY_I18N']['lang']);
}

/**
 * Translate $key, replacing "{0}", "{1}", ... with the values in $args.
 * Unknown keys are returned unchanged so it's obvious what is missing.
 */
function t($key, $args = array())
{
	if (! isset($GLOBALS['ALLSKY_I18N']))
		allsky_i18n_init();

	$strings = $GLOBALS['ALLSKY_I18N']['strings'];
	$text = isset($strings[$key]) ? $strings[$key] : $key;

	if (count($args) > 0) {
		$replace = array();
		foreach ($args as $name => $value)
			$replace['{' . $name . '}'] = (string) $value;
		$text = strtr($text, $replace);
	}

	return($text);
}

/**
 * Same as t() but safe to use inside an HTML attribute.
 */
function t_attr($key, $args = array())
{
	return(htmlspecialchars(t($key, $args), ENT_QUOTES, 'UTF-8'));
}

/**
 * Return the "js." strings without the prefix, for use in JavaScript.
 * They are exposed as window.ALLSKY_I18N.strings and read by js/i18n.js.
 */
function allsky_i18n_js_strings()
{
	$strings = array();
	if (! isset($GLOBALS['ALLSKY_I18N']['strings']))
		return($strings);

	foreach ($GLOBALS['ALLSKY_I18N']['strings'] as $key => $value) {
		if (strncmp($key, 'js.', 3) === 0)
			$strings[substr($key, 3)] = $value;
	}

	return($strings);
}
