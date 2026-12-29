<?php
session_start();

// Relative path from this page's URL to the bookMaker folder. This file is symlinked into books at
// different depths, so walk up from the requested script instead of hardcoding "../".
$root = '../';
for ($i = 0; $i < 6 && !is_file(dirname($_SERVER['SCRIPT_FILENAME']) . "/{$root}resize/resize.js"); $i++) {
        $root .= '../';
}

$isLTI = array_key_exists("lis_person_name_given", $_POST);

// No LTI launch and no Shibboleth identity: log in. Books without their own .htaccess are public.
if (!$isLTI && !array_key_exists("cn", $_SERVER) && file_exists(dirname($_SERVER['SCRIPT_FILENAME']) . "/.htaccess")) {
        if (!empty($_SERVER['Shib-Session-ID'])) {
                // Already logged in but no cn was released; redirecting again would loop forever.
                http_response_code(403);
                exit("You are logged in, but your NetID (cn) was not provided to this application. Please contact support.");
        }
        $target = "https://" . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
        header("Location: /Shibboleth.sso/Login?target=" . rawurlencode($target));
        exit;
}

print"<script>var ses;</script>";
if($isLTI){
        $_SESSION['mail']= $_POST['lis_person_contact_email_primary'];
        $_SESSION['givenName']= $_POST['lis_person_name_given'];
        $_SESSION['nickname']=  $_POST['lis_person_name_given'];;
        $_SESSION['sn']=  $_POST['lis_person_name_family'];
        $JSON_POST=json_encode($_POST);
        print <<<EOT
 
 <script src="{$root}LTI/js/grading.js"></script>
                <script>
                ses=$JSON_POST;
        </script>
EOT;
}

?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Book Maker</title>
   <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script> 
   <script src="sourceFiles/js/checkMenu.js"></script>
    <script src="<?= $root ?>resize/resize.js"></script>
    <script src="sourceFiles/js/progress.js"></script>
    <script src="sourceFiles/js/script.js"></script>
    <script src="sourceFiles/js/colorPicker.js"></script>
    <link rel="stylesheet" href="sourceFiles/css/style.css">
    <link rel="stylesheet" href="localData/GeneralFiles/styleCustom.css">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $root ?>icon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $root ?>icon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= $root ?>icon/favicon-16x16.png">
    <link rel="manifest" href="<?= $root ?>icon/manifest.json">
    <link rel="mask-icon" href="<?= $root ?>icon/safari-pinned-tab.svg" color="#5bbad5">
    <link rel="shortcut icon" href="<?= $root ?>icon/favicon.ico">
    <meta name="msapplication-config" content="<?= $root ?>icon/browserconfig.xml">
    <meta name="theme-color" content="#ffffff">
<?php
/*
print"<script>var ses;</script>";
if(array_key_exists("lis_person_name_given", $_POST)){
$JSON_POST=json_encode($_POST);
print <<<EOT
 <script src="{$root}LTI/js/grading.js"></script>
<script>
ses=$JSON_POST;
</script>
EOT;
}
else{
print_r("<!---not found $_POST----->");

}

*/
?>

</head>

<body>
    <div id="stage" class="screen">
        <div id="header">
            <div id="headerContent">
                <div id="moduleTitle"></div>
            </div>
            <div id="fullScreenButton"></div>
        </div>
        <div id="sidebar"></div>
        <div id="content">
          <div id="gradesOverlayTransparent" class="hidden">
          </div>
            <div id="gradesOverlay" class="hidden">
              <div id="gradesOverlayHeader"><u>Grades</u></div>
              <div id="gradesOverlayContent">Not Avaliable Yet!</div>
            </div>
            <div id="contentLoader"></div>
            <div id="overlay"></div>
        </div>
        <div id="footer">
            <div id="gradingInfo"></div>
            <div id="pageNumberLabel">Section</div>
            <div id="pageNumberText">?-?</div>
            <div id="buttonPrevious"></div>
            <div id="buttonNext"></div>
            <div id="overlayButtons">
                <div id="overlayButton1" class="overlayButton rounded"></div>
                <div id="overlayMenu" class="hidden">
                  <div id="overlayMenuOptions"></div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
