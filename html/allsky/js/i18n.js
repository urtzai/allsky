"use strict";

/**
 * Client-side counterpart of the server's i18n.php.
 *
 * index.php writes the translated "js." strings into window.ALLSKY_I18N
 * and this file exposes them through allskyT().
 *
 *	allskyT("not_dark_yet", location, time, duration)
 *
 * "{0}", "{1}", ... in the translated text are replaced by the arguments.
 * Unknown keys are returned unchanged so it's obvious what is missing.
 */

(function (window) {
	function allskyT(key) {
		var data = window.ALLSKY_I18N;
		var text = (data && data.strings && data.strings[key] !== undefined) ?
			data.strings[key] : key;

		for (var i = 1; i < arguments.length; i++) {
			text = text.split("{" + (i - 1) + "}").join(arguments[i]);
		}

		return text;
	}

	window.allskyT = allskyT;
	window.allskyLang = function () {
		return (window.ALLSKY_I18N && window.ALLSKY_I18N.lang) || "en";
	};
})(window);
