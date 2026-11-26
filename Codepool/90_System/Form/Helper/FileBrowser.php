<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

class ML_Form_Helper_FileBrowser {

    /**
     * Resolves the document root of the shop.
     *
     * @return string|false false if it is not set or cannot be resolved
     */
    protected function getResolvedDocumentRoot() {
        if (!isset($_SERVER['DOCUMENT_ROOT']) || $_SERVER['DOCUMENT_ROOT'] === '') {
            return false;
        }

        return realpath($_SERVER['DOCUMENT_ROOT']);
    }

    /**
     * Resolves a request supplied directory and keeps it inside the document root.
     *
     * @param string $sPath path as it came in from the request
     * @param string $sDocumentRoot already resolved document root
     * @return string|false resolved path, or false if it does not exist or escapes the document root
     */
    protected function resolvePathInDocumentRoot($sPath, $sDocumentRoot) {
        $sReal = realpath($sPath);
        if ($sReal === false) {
            return false;
        }
        if ($sReal !== $sDocumentRoot
            && strpos($sReal, $sDocumentRoot.DIRECTORY_SEPARATOR) !== 0
        ) {
            return false;
        }

        return $sReal;
    }

    public function getConfiguredBasePath() {
        $sDocumentRoot = $this->getResolvedDocumentRoot();
        if ($sDocumentRoot === false) {
            // The whole tree is relative to the document root, so without it there is
            // nothing to show: say so instead of rendering an empty dialog. Not
            // translated on purpose, this is a server misconfiguration and a new i18n
            // key would mean touching every language file of this module for it.
            echo '<div class="catelem">Document root is not available.</div>';

            return;
        }

        $dir = MLRequest::gi()->data('configPath');

        // if configuration is not preset -> set default directory
        if (empty($dir)) {
            $dir = $sDocumentRoot;
        }

        // configPath is request data, so confine it before it reaches the filesystem
        $dir = $this->resolvePathInDocumentRoot($dir, $sDocumentRoot);
        if ($dir === false) {
            $dir = $sDocumentRoot;
        }

        $dir = ltrim($dir, DIRECTORY_SEPARATOR);
        $dir = rtrim($dir, DIRECTORY_SEPARATOR);

        $explode = explode(DIRECTORY_SEPARATOR, $dir);
        //echo print_m($explode);

        $fullPathCheck = DIRECTORY_SEPARATOR;
        $countDirectories = 0;

        foreach ($explode as $item) {
            $fullPathCheck .= $item.DIRECTORY_SEPARATOR;
            // skip while just a part is in string and it not full match
            // $dir is resolved, so the root has to be compared resolved as well: with a
            // symlinked document root the raw value never matches and every segment above
            // the web root would be rendered as a tree node
            if (strstr($sDocumentRoot, $fullPathCheck) && ($sDocumentRoot != $fullPathCheck)) {
                continue;
            }
            if (rtrim($sDocumentRoot, DIRECTORY_SEPARATOR) == rtrim($fullPathCheck, DIRECTORY_SEPARATOR)) {
                $item = rtrim($fullPathCheck, DIRECTORY_SEPARATOR);
            }
            /*
            echo $_SERVER['DOCUMENT_ROOT'];
            echo "\n<br>";
            echo $fullPathCheck;
            echo "\n<br>";
            //*/
            if (!is_dir($fullPathCheck)) {
                break;
            }
            $countDirectories++;

            // check if directory has subdirectories
            $subDir = new DirectoryIterator($fullPathCheck);
            $bHasSubDirs = false;
            foreach ($subDir as $subFileInfo) {
                if ($subFileInfo->isDir() && !$subFileInfo->isDot()) {
                    $bHasSubDirs = true;
                    break;
                }
            }
            if ($bHasSubDirs) {
                $class = 'plus';
            } else {
                $class = 'leaf';
            }

            // Select "tick" element which is configured
            if ($class == 'leaf'
                && (trim($dir, DIRECTORY_SEPARATOR) == trim($fullPathCheck, DIRECTORY_SEPARATOR))
            ) {
                $class .= ' tick';
            }

            echo '
                            <div class="catelem" id="y_'.$item.'">
                                <span class="toggle '.$class.'" id="y_toggle_'.$item.'" data-path="'.$fullPathCheck.'">&nbsp;</span>
                                <div class="catname" id="y_select_'.$item.'">
                                    <span class="catname">'.fixHTMLUTF8Entities($item).'</span>
                        ';
        }
        while ($countDirectories > 0) {
            $countDirectories--;
            echo '
                                </div>
                            </div>
                        ';
        }
    }

    /**
     * @param $controller ML_Form_Helper_FileBrowser
     * @return null
     */
    public function getDirectories() {
        // Checks if directory has child's if not return 'leaf'
        $bHasChilds = false;

        $sDocumentRoot = $this->getResolvedDocumentRoot();
        if ($sDocumentRoot === false) {
            echo 'leaf';

            return;
        }

        // path is request data, so confine it before it reaches the filesystem
        $basePath = $this->resolvePathInDocumentRoot(MLRequest::gi()->data('path'), $sDocumentRoot);
        if ($basePath === false) {
            echo 'leaf';

            return;
        }
        $basePath = rtrim($basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        $configPath = MLRequest::gi()->data('configPath');
        //echo $configPath."\n<br>";
        $dir = new DirectoryIterator($basePath);
        foreach ($dir as $fileinfo) {
            if ($fileinfo->isDir() && !$fileinfo->isDot()) {
                $bHasChilds = true;
                $item = $fileinfo->getFilename();

                //extend current path
                $currentPath = $basePath.$item.DIRECTORY_SEPARATOR;
                #echo "<br>".$configPath;
                #echo "<br>".$currentPath;
                #echo "<br>".var_dump(strpos($configPath, $currentPath));

                // if paths are the same then its already displayed
                if (strpos($configPath, $currentPath) !== false) {
                    continue;
                }

                $subDir = new DirectoryIterator($currentPath);
                $bHasSubDirs = false;
                foreach ($subDir as $subFileInfo) {
                    if ($subFileInfo->isDir() && !$subFileInfo->isDot()) {
                        $bHasSubDirs = true;
                        break;
                    }
                }

                if ($bHasSubDirs) {
                    $class = 'plus';
                } else {
                    $class = 'leaf';
                }

                //echo "\t\t".$fileinfo->getFilename()."\n";
                echo '
                            <div class="catelem" id="y_'.$item.'">
                                <span class="toggle '.$class.'" id="y_toggle_'.$item.'" data-path="'.$currentPath.'">&nbsp;</span>
                                <div class="catname" id="y_select_'.$item.'">
                                    <span class="catname">'.fixHTMLUTF8Entities($item).'</span>
                                </div>
                            </div>
                ';
            }
        }

        if ($bHasChilds === false) {
            echo 'leaf';
        }
    }

}
