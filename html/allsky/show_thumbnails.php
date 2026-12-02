<?php
	$configFilePrefix = "../";
	include_once('functions.php'); disableBuffering();	 // must be first line
	// Settings are now in $webSettings_array.

	// The caller can pass a translation key ("$titleKey") instead of text ($title).
	if (isset($titleKey))
		$title = t($titleKey);

	if (! isset($dir) || ! isset($prefix) || ! isset($title)) {
		echo "<p>" . t("thumbnails.internal_args") . "</p>";
		echo t("thumbnails.internal_args_detail");
		exit;
	}
	$homePage = v("homePage", null, $webSettings_array);
	$includeGoogleAnalytics = v("includeGoogleAnalytics", false, $homePage);
	$thumbnailsortorder = v("thumbnailsortorder", "ascending", $homePage);
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(allsky_i18n_lang(), ENT_QUOTES, 'UTF-8'); ?>">
	<head>
		<meta http-equiv="Content-Type" content="text/html" />
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="shortcut icon" type="image/png" href="../allsky-favicon.png">
		<title><?php echo $title; ?></title>

<?php	if ($includeGoogleAnalytics && file_exists("../js/analyticsTracking.js")) {
			echo "<script src='../js/analyticsTracking.js'></script>";
		}
		// TODO: Don't think Jquery is needed:  <script src="../js/jquery.min.js"></script>
?>
		<link href="../font-awesome/css/all.min.css" rel="stylesheet">
		<link href="../css/allsky.css" rel="stylesheet">
	</head>
	<body>
		<?php display_thumbnails($dir, $prefix, $title); ?>
	</body>
</html>
