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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/*
 * To change this template, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Image
 *
 * @author mba
 */
class ML_Base_Model_Image {

    protected static $processingTimePerImage = array();
    protected static $cache = array();
    protected static $imageSizeCache = array();
    protected static $aImageType = array();

    /**
     * Records the processing time for an image operation
     * 
     * @param string $sSrc Image source path
     * @param int $line Line number from where this method is called
     * @param float $startTime Microtime when the operation started
     * @return float Current microtime for chaining operations
     */
    public function recordProcessingTime($sSrc, $line, $startTime) {
        self::$processingTimePerImage[$sSrc][$line] = microtime2human(microtime(true) - $startTime);
        return microtime(true);
    }

    protected function getImageType($sSrc) {
        if (!isset(self::$aImageType[$sSrc])) {
            $this->checkImageFormat($sSrc);
        }
        return self::$aImageType[$sSrc];
    }

    /**
     * Removes a query string and a fragment from an image path or URL.
     *
     * Shopware 6.5+ appends a cache buster to every media URL
     * (".../1490_jpg.webp?ts=1789442216"). Without cutting that off, pathinfo()
     * reports "webp?ts=1789442216" as the file extension, the image counts as an
     * unsupported format and is dropped - the marketplace request is then sent
     * without any picture at all.
     *
     * @param string $sSrc
     * @return string
     */
    protected function stripQueryString($sSrc) {
        if (MLHelper::getRemote()->isUrl($sSrc)) {
            $sPath = parse_url($sSrc, PHP_URL_PATH);
            return empty($sPath) ? $sSrc : $sPath;
        }
        // A local file name may legally contain "?" or "#" ("C#-Buch.jpg"), so the
        // string is only cut when doing so actually uncovers an image extension.
        // That is exactly the Shopware cache buster case and nothing else.
        $iPos = strcspn($sSrc, '?#');
        if ($iPos === strlen($sSrc)) {
            return $sSrc;
        }
        $sCandidate = substr($sSrc, 0, $iPos);
        return $this->hasSupportedImageExtension($sCandidate) && !$this->hasSupportedImageExtension($sSrc)
            ? $sCandidate
            : $sSrc;
    }

    /**
     * Does the file name end in one of the image extensions magnalister processes?
     *
     * @param string $sPath
     * @return bool
     */
    protected function hasSupportedImageExtension($sPath) {
        return in_array(
            strtolower(pathinfo($sPath, PATHINFO_EXTENSION)),
            array('jpg', 'jpeg', 'png', 'gif', 'webp'),
            true
        );
    }

    /**
     * Is the source image a webp file?
     *
     * Checked on the file name on purpose: IMAGETYPE_WEBP only exists as of PHP 7.1
     * and checkImageFormat() defines it with a wrong fallback value on older versions.
     *
     * @param string $sSrc
     * @return bool
     */
    protected function isWebp($sSrc) {
        return strtolower(pathinfo($this->stripQueryString($sSrc), PATHINFO_EXTENSION)) === 'webp';
    }

    /**
     * Appends ".jpg" to a ".webp" destination file name ("a.webp" -> "a.webp.jpg").
     *
     * Generated images are always written by imagejpeg(), so the destination of a webp
     * source holds JPEG data. Keeping the ".webp" name would hand the marketplaces a
     * webp URL for a JPEG file - eBay for instance only accepts JPEG, PNG, GIF, BMP
     * and TIFF and rejects the picture.
     *
     * The ".webp" part is kept instead of being replaced: a product may hold both
     * "a.jpg" and "a.webp", and replacing would map both onto the same destination
     * file, so the two images would overwrite each other on every run.
     *
     * @param string $sFileName
     * @return string
     */
    protected function appendJpgToWebpFileName($sFileName) {
        if (strtolower(pathinfo($sFileName, PATHINFO_EXTENSION)) === 'webp') {
            $sFileName .= '.jpg';
        }
        return $sFileName;
    }

    public function __construct() {

    }

    /**
     * @param $sSrc
     * @param $sType
     * @param $iMaxWidth
     * @param $iMaxHeight
     * @param bool $blUrlOnly
     * @return array|string
     * @throws Exception
     */
    public function resizeImage($sSrc, $sType, $iMaxWidth, $iMaxHeight, $blUrlOnly = false) {
        if (empty($sSrc)) {
            throw new Exception('Image path is empty', 1652878573);
        }
        $originalSrc = $sSrc;
        $sSrc = $this->normalizeURL($sSrc);

        // prevent duplicate generation of same image in same process
        $imgHash = md5($sSrc.$sType.$iMaxWidth.$iMaxHeight.$blUrlOnly);
        try {
            if (array_key_exists($imgHash, self::$cache)) {
                $mResult = self::$cache[$imgHash];
            } else {
                // check if image has supported format
                $this->checkImageFormat($sSrc);

                $sType = strtolower($sType);
                $this->checkDirectory(MLHttp::gi()->getImagePath(''), array($sType, $iMaxWidth.($iMaxWidth === $iMaxHeight ? '' : 'x'.$iMaxHeight).'px'));
                $sDst = $this->getDestinationPath($sSrc, $sType, $iMaxWidth, $iMaxHeight);
                $oTable = MLDatabase::getTableInstance('image')
                    ->init()
                    ->set('sourcePath', $sSrc)
                    ->set('destinationPath', MLHttp::gi()->getImagePath($sDst))
                    ->load();
                $isDestActual = $oTable->destinationIsActual();
                if ($oTable->get('skipCheck') == 0 && !$isDestActual) {// generate
                    $imageSizeResult = $this->getimagesize($sSrc);
                    if ($imageSizeResult) {//@getimagesize($sSrc) used because file_existed cannot recognize image url which like http://www.usersite.com/image.jpg
                        // some fatal error is not displayed to the customer , so regenerate it with own request to shop controller
                        // eg. $this->callNotExistingMethod();
                        MLCache::gi()->set('Model_Image__BrokenImageResize', array(
                            'sSrc'       => $oTable->get('sourcePath'),
                            'sDst'       => $oTable->get('destinationPath'),
                            'iMaxWidth'  => $iMaxWidth,
                            'iMaxHeight' => $iMaxHeight
                        ));
                        $this->resize($sSrc, $iMaxWidth, $iMaxHeight, MLHttp::gi()->getImagePath($sDst));
                        MLCache::gi()->delete('Model_Image__BrokenImageResize');
                        // Mark as actual if destination file exists (covers both resize and copy cases)
                        if ($this->destinationFileExists(MLHttp::gi()->getImagePath($sDst))) {
                            $oTable->destinationIsActual(true);
                        } else {
                            // Destination file doesn't exist - delete DB entry and throw
                            $oTable->delete();
                            throw new Exception('Image resize/copy failed', 1652878574);
                        }
                    } else { // delete
                        $oTable->delete();
                        if (MLShop::gi()->getShopSystemName() !== 'shopware') {// in shopware we use fallback method to get image via shopware services
                            MLMessage::gi()->addDebug('Image doesn\'t exist :'.$sSrc);
                        }
                        // The message matters: an exception without one is dropped by
                        // MLMessage::add(), and the reason why an image was not resized
                        // never reaches the log.
                        throw new Exception('Image cannot be read, it is not resized: '.$sSrc, 1652878575);
                    }
                } elseif ($oTable->get('skipCheck') == 1) { // setToActual
                    $oTable->destinationIsActual(true);
                }
                if ($blUrlOnly) {
                    self::$cache[$imgHash] = MLHttp::gi()->getImageUrl($sDst);
                    $mResult = self::$cache[$imgHash];
                } else {
                    $aSize = $this->getDestinationImageSize(MLHttp::gi()->getImagePath($sDst));
                    $iWidth = $aSize ? $aSize[0] : null;
                    $iHeight = $aSize ? $aSize[1] : null;
                    self::$cache[$imgHash] = array(
                        'url'    => MLHttp::gi()->getImageUrl($sDst),
                        'width'  => $iWidth,
                        'height' => $iHeight,
                        'alt'    => basename($sSrc)
                    );
                    $mResult = self::$cache[$imgHash];
                }
            }

        } catch (Throwable $ex) {
            $this->handleExceptions($ex);
            $mResult = false;
        }
        if ($mResult === false) {
            $mResult = $this->resizeImageFallback($sSrc, $sType, $iMaxWidth, $iMaxHeight, $blUrlOnly, $imgHash, $originalSrc);
        }

        return $mResult;
    }

    protected function checkDirectory($sMainDir, $aDirs) {
        $sPath = $sMainDir;
        foreach ($aDirs as $sDir) {
            $sPath .= $sDir . DIRECTORY_SEPARATOR;
            if (!file_exists($sPath)) {
                mkdir($sPath);
            }
        }
    }

    protected function resize($sSrc, $iMaxWidth, $iMaxHeight, $sDst, $iCompression = 95) {
        $this->removeExistingImage($sDst);
        $src = array();
        $dst = array();

        $dimensions = $this->getimagesize($sSrc);

        if (is_array($dimensions)) {
            $src['w'] = $dimensions[0];
            $src['h'] = $dimensions[1];
            if (isset($dimensions[2])) {
                $src['type'] = $dimensions[2];
            }

            if ($iMaxWidth == '0') {
                $iMaxWidth = ($src['w'] / ($src['h'] / $iMaxHeight));
            }

            $thiso = ($src['w'] / $iMaxWidth);
            $thisp = ($src['h'] / $iMaxHeight);
            $dst['w'] = ($thiso > $thisp) ? $iMaxWidth : round($src['w'] / $thisp); // width
            $dst['h'] = ($thiso > $thisp) ? round($src['h'] / $thiso) : $iMaxHeight; // height
            if ($src['w'] < $dst['w'] || $src['h'] < $dst['h']) {
                //we don't increase size of image, that will damage resolution
                $iImageType = $this->getImageType($sSrc);
                if ($iImageType == IMAGETYPE_PNG || $this->isWebp($sSrc)) {
                    // Keep the original size, but still run through the JPEG encoder
                    // below. A webp source must not be copied as it is: its destination
                    // is a .jpg file (see appendJpgToWebpFileName()) and a raw copy would
                    // put webp data into it.
                    $dst['w'] = $src['w'];
                    $dst['h'] = $src['h'];
                } else {
                    // Image is smaller than requested size - don't upscale JPG/GIF images
                    // Just copy the original to destination
                    return $this->copyImage($sSrc, $sDst);
                }
            }
        }
        list($warning, $sImageContent) = $this->getImageContent($sSrc);
        ob_start();
        $src['image'] = imagecreatefromstring($sImageContent);
        $imageWarnings = ob_get_clean();
        if (!empty($imageWarnings) && MLSetting::gi()->blDev) {
            MLMessage::gi()->addDebug(__LINE__ . ':' . microtime(true), array($imageWarnings));
        }
        if (
            !is_resource($src['image'])
            && (!class_exists('GdImage') || !($src['image'] instanceof GdImage))//PHP 8
        ) {
            unset($src);
            unset($dst);
            return false;
        }

        $success = true;
        if (function_exists('imagecreatetruecolor')) {
            $dst['image'] = imagecreatetruecolor($dst['w'], $dst['h']); // created thumbnail reference GD2
        } else {
            $dst['image'] = imagecreate($dst['w'], $dst['h']); // created thumbnail reference GD1
        }
        //use white background when png image has transparent background
        $white = imagecolorallocate($dst['image'], 255, 255, 255);
        imagefilledrectangle($dst['image'], 0, 0, $dst['w'], $dst['h'], $white);

        if (imagecopyresampled($dst['image'], $src['image'], 0, 0, 0, 0, $dst['w'], $dst['h'], $src['w'], $src['h'])) {
            $success = $this->saveGeneratedImage($dst['image'], $sDst, $iCompression);
        } else {
            $success = false;
        }
        // Since PHP 8.0, imagedestroy() does nothing: the GdImage object gets freed automatically
        // once it is no longer used. So on PHP 8 and newer the call is skipped (it is deprecated since PHP 8.5).
        if (PHP_VERSION_ID < 80000) {
            imagedestroy($src['image']);
            imagedestroy($dst['image']);
        }

        unset($src);
        unset($dst);

        return $success;
    }

    public function getFallbackUrl($sSrc, $sDst, $iX, $iY) {
        throw new Exception('Not implemented.', 1449231812);
    }

    public function getDestinationPath($sSrc, $sType, $iMaxWidth, $iMaxHeight) {
        $blWasUrl = MLHelper::getRemote()->isUrl($sSrc);
        $sSrc = $this->stripQueryString($sSrc);
        if ($blWasUrl) {
            $sSrc = rawurldecode($sSrc);
        }
        $sFileName = str_replace(array(' ', "<", ">", ":", '"', "/", "\\", "|", "?", "*"), '', pathinfo($sSrc, PATHINFO_BASENAME));
        $sFileName = $this->appendJpgToWebpFileName($sFileName);
        $sDst = $sType.'/'.$iMaxWidth.($iMaxWidth === $iMaxHeight ? '' : 'x'.$iMaxHeight).'px/'.$sFileName;
        return $sDst;
    }

    /**
     * Check if destination file exists.
     * Can be overridden in shop-specific classes for remote/cloud storage (e.g., Flysystem).
     *
     * @param string $sDestPath Full destination path
     * @return bool
     */
    protected function destinationFileExists($sDestPath) {
        return file_exists($sDestPath);
    }

    /**
     * Get dimensions of destination image file.
     * Can be overridden in shop-specific classes for remote/cloud storage (e.g., Flysystem).
     *
     * @param string $sDestPath Full destination path
     * @return array|false [width, height] or false on failure
     */
    protected function getDestinationImageSize($sDestPath) {
        $result = @getimagesize($sDestPath);
        if ($result !== false) {
            return array($result[0], $result[1]);
        }
        return false;
    }

    /**
     * Get Image Size
     *
     * @param string $url
     * @param string $referer
     * @return array|bool
     */
    public function getimagesize_curl($url, $referer = '', $blDecoded = false) {
        // Set headers
        $headers = array('Range: bytes=0-131072');
        if (!MLHelper::getRemote()->isUrl($url)) {
            return false;
        }
        if (!empty($referer)) {
            array_push($headers, 'Referer: '.$referer);
        }

        // Get remote image
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        $data = curl_exec($ch);
        $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_errno = curl_errno($ch);
        $curl_err = curl_error($ch);
        // Since PHP 8.0, curl_close() does nothing: the cURL handle is an object and gets freed automatically
        // once it is no longer used. So on PHP 8 and newer the call is skipped (it is deprecated since PHP 8.5),
        // and on PHP 7.x and older it still runs. PHP_VERSION_ID exists since PHP 5.2.7.
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }

        // Get network status

        if ($http_status != 200) {
            MLMessage::gi()->addDebug('Problem by getting image url:'.$url, array(basename($url), $http_status, $url, $curl_errno, $curl_err));
            //echo 'HTTP Status[' . $http_status . '] Errno [' . $curl_errno . ']';
            return false;
        }

        ob_start();
        // Process image
        $image = imagecreatefromstring($data);
        $imageWarnings = ob_get_clean();
        if (!empty($imageWarnings) && MLSetting::gi()->blDev) {
            MLMessage::gi()->addDebug(__LINE__ . ':' . microtime(true), array($imageWarnings));
        }
        if (empty($image)) {//a case that happened for a customer, even if the http_status is 200
            MLMessage::gi()->addDebug('Problem by getting image url:'.$url);
            //echo 'HTTP Status[' . $http_status . '] Errno [' . $curl_errno . ']';
            return false;
        }
        ob_start();
        $dims = array(imagesx($image), imagesy($image));
        // Since PHP 8.0, imagedestroy() does nothing: the GdImage object gets freed automatically
        // once it is no longer used. So on PHP 8 and newer the call is skipped (it is deprecated since PHP 8.5).
        if (PHP_VERSION_ID < 80000) {
            imagedestroy($image);
        }
        $imageWarnings = ob_get_clean();
        if (!empty($imageWarnings) && MLSetting::gi()->blDev) {
            MLMessage::gi()->addDebug(__LINE__ . ':' . microtime(true), array($imageWarnings));
        }
        return $dims;
    }

    public function getimagesize($sSrc) {
        $blReturn = false;
        $sSrc = trim($sSrc);

        // check cache
        $imgSourceHash = md5($sSrc);
        if (array_key_exists($imgSourceHash, self::$imageSizeCache)) {
            return self::$imageSizeCache[$imgSourceHash];
        }

        // get image size
        if (
            stripos($sSrc, 'http') !== 0 || //if the image source is file-system path
            ini_get('allow_url_fopen')//if accessing URL object like files is enabled.
        ) {
            $blReturn = @getimagesize($sSrc);
        }
        if ($blReturn === false) {
            $blReturn = $this->getimagesize_curl($sSrc);
        }

        //set cache
        self::$imageSizeCache[$imgSourceHash] = $blReturn;


        return $blReturn;
    }

    /**
     * @param $sSrc
     * @return mixed|string
     */
    protected function normalizeURL($sSrc) {
        if (stripos(trim($sSrc), 'http') === 0) {
            $base = basename($sSrc);
            $base = substr($base, 0, strrpos($base, '.'));
            $sSrc = str_replace($base, rawurlencode(rawurldecode($base)), $sSrc);
        }

        //Note: HTTPS is only supported when the openssl extension is enabled otherwise magnalister replace https with http to prevent error in @getimagesize function.
        if (!($this->getimagesize($sSrc))) {
            $sSrc = trim($sSrc); // Get rid of any accidental whitespace
            $parsed = parse_url($sSrc); // analyse the URL
            if (isset($parsed['scheme']) && strtolower($parsed['scheme']) == 'https') {
                // If it is https, change it to http
                $sSrc = 'http://'.substr($sSrc, 8);
            }
        }
        return $sSrc;
    }

    /**
     * Check if Image has supported format, if not throw exception
     * @param $sSrc
     * @throws Exception
     */
    protected function checkImageFormat($sSrc) {
        $iImageType = function_exists('exif_imagetype') ? @exif_imagetype($sSrc) : false;
        if ($iImageType !== false) {
            $supportedFormats = array(
                1,//IMAGETYPE_GIF
                2,//IMAGETYPE_JPEG
                3,//IMAGETYPE_PNG
                18//IMAGETYPE_WEBP
            );
            if (
                !in_array($iImageType, $supportedFormats) ||
                ($iImageType === 18 && $this->isWebpAnimated($sSrc)
                )
            ) {
                throw new Exception('"'.$iImageType.'" format not supported.', 1652878471);
            }
            self::$aImageType[$sSrc] = $iImageType;
        } else {
            defined('IMAGETYPE_WEBP') or define('IMAGETYPE_WEBP', 1);//php 5.6
            // check if format is supported
            $supportedFormats = array(
                'png' => IMAGETYPE_PNG,
                'jpg' => IMAGETYPE_JPEG,
                'jpeg' => IMAGETYPE_JPEG,
                'gif' => IMAGETYPE_GIF,
                'webp' => IMAGETYPE_WEBP,
            );

            $pathInfo = pathinfo($this->stripQueryString($sSrc));

            $extension = null;
            if (isset($pathInfo['extension'])) {
                if (extension_loaded('mbstring')) {
                    $extension = mb_strtolower($pathInfo['extension']);
                } else {
                    $extension = strtolower($pathInfo['extension']);
                }
            }
            if (
                !isset($extension) || !isset($supportedFormats[$extension]) ||
                ($extension === 'webp' && $this->isWebpAnimated($sSrc))
            ) {
                throw new Exception(
                    isset($extension)
                        ? $extension.' format not supported.'
                        // without a message MLMessage::add() drops the entry and the
                        // image would be skipped without any trace in the log
                        : 'file name without extension, format not supported.',
                    1652878471
                );
            }
            self::$aImageType[$sSrc] = $supportedFormats[$extension];
        }
    }

    protected function isWebpAnimated($src) {
        list($warning, $webpContents) = $this->getImageContent($src);
        $where = strpos($webpContents, "ANMF");
        if ($where !== FALSE) {
            $isAnimated = true;
        } else {
            $isAnimated = false;
        }
        return $isAnimated;
    }


    /**
     * @param Exception $ex
     * @throws Exception
     */
    protected function handleExceptions($ex) {
        throw $ex;
    }

    protected function resizeImageFallback($sSrc, $sType, $iMaxWidth, $iMaxHeight, $blUrlOnly, $imgHash, $originalSrc) {
        return false;
    }

    public function removeExistingImage($sDst) {
        if (file_exists($sDst)) {
            unlink($sDst);
        }
    }

    /**
     * @param $sSrc
     * @param $sDst
     * @return bool
     */
    protected function copyImage($sSrc, $sDst) {
        return @copy($sSrc, $sDst);
    }

    /**
     * @param $sSrc
     * @return array
     */
    protected function getImageContent($sSrc) {
        $sImageContent = @MLHelper::getRemote()->fileGetContents($sSrc, $warning, 10, null);
        return array($warning, $sImageContent);
    }

    /**
     * @param $image
     * @param $sDst
     * @param $iCompression
     * @return bool
     */
    protected function saveGeneratedImage($image, $sDst, $iCompression) {
        $success = @imagejpeg($image, $sDst, $iCompression);
        return $success;
    }

    public function getProcessingTimePerImage() {
        return self::$processingTimePerImage;
    }

}
