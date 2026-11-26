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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

/**
 * System tab "AI-Assistent": explains how to connect magnalister to an AI client (Claude, Codex) via MCP.
 * Static page, all texts come from I18n/<Lang>/aiassistant.php.
 */
class ML_AiAssistant_Controller_AiAssistant extends ML_Core_Controller_Abstract {

    const SERVER_URL = 'https://mcp.magnaconnector.com/mcp';

    /**
     * Header the AI client sends with every request; the value is "Bearer " plus the customer's token.
     */
    const AUTH_HEADER = 'authorization';

    /**
     * Customers create their token there, signed in with their magnalister customer number and password.
     */
    const TOKEN_URL = 'https://magnatools.com/magnaconnector/';

    /**
     * Shopware's own guide for its MCP server (integration, client configuration)
     */
    const SHOPWARE_MCP_GUIDE_URL = 'https://developer.shopware.com/docs/products/tools/mcp-server/getting-started.html';

    /**
     * Page where customers ask for Early Access, %s is the language: de, or en for all others
     */
    const EARLY_ACCESS_URL = 'https://magnatools.com/%s/';

    /**
     * API call that tells whether customers can create their token themselves. It must not need a passphrase.
     */
    const STATUS_ACTION = 'GetAiAssistantStatus';

    /**
     * Seconds to wait for the status, the page has to open quickly even if the API is slow
     */
    const STATUS_TIMEOUT = 3;

    protected $blSelfServiceLive = null;

    public function __construct() {
        parent::__construct();
        MLSetting::gi()->add('aCss', array('magnalister.aiassistant.css?%s'), true);
        MLSetting::gi()->add('aJs', 'magnalister.aiassistant.js?%s');
    }

    public function getServerUrl() {
        return self::SERVER_URL;
    }

    public function getAuthHeader() {
        return self::AUTH_HEADER;
    }

    public function getTokenUrl() {
        return self::TOKEN_URL;
    }

    public function getEarlyAccessUrl() {
        return sprintf(self::EARLY_ACCESS_URL, strtolower(MLI18n::gi()->getLang()) === 'de' ? 'de' : 'en');
    }

    /**
     * Live: customers create their token on magnatools.com. Otherwise we send it after accepting them for Early Access.
     * @return bool false as well if the API cannot tell
     */
    public function isSelfServiceLive() {
        if ($this->blSelfServiceLive === null) {
            $this->blSelfServiceLive = false;
            $oConnector = MagnaConnector::gi();
            try {
                $oConnector->setTimeOutInSeconds(self::STATUS_TIMEOUT);
                $aResult = $oConnector->submitRequestCached(array('ACTION' => self::STATUS_ACTION, 'SUBSYSTEM' => 'Core'));
                $this->blSelfServiceLive = !empty($aResult['DATA']['Live']);
            } catch (Exception $oEx) {
            }
            $oConnector->resetTimeOut();
        }
        return $this->blSelfServiceLive;
    }

    /**
     * magnalister customer number, needed to sign in on magnatools.com
     * @return string empty if unknown
     */
    public function getCustomerId() {
        try {
            return (string)MLShop::gi()->getCustomerId();
        } catch (Exception $oEx) {
            return '';
        }
    }

    /**
     * Example questions for the chat preview, each with three work steps and three result rows.
     * @return array key => array(chip, question, steps[], rows[] (name, meta, value), foot)
     */
    public function getExamples() {
        $aExamples = array();
        foreach (array('bestseller', 'revenue', 'orders') as $sKey) {
            $sPrefix = 'ML_AIASSISTANT_EXAMPLE_'.strtoupper($sKey).'_';
            $aExample = array(
                'chip'     => $this->text($sPrefix.'CHIP'),
                'question' => $this->text($sPrefix.'QUESTION'),
                'steps'    => array(),
                'rows'     => array(),
                'foot'     => $this->text($sPrefix.'FOOT'),
            );
            for ($i = 1; $i <= 3; $i++) {
                $aExample['steps'][] = $this->text($sPrefix.'STEP'.$i);
                $aExample['rows'][] = explode('|', $this->text($sPrefix.'ROW'.$i), 3) + array('', '', '');
            }
            $aExamples[$sKey] = $aExample;
        }
        return $aExamples;
    }

    /**
     * Installation guides per AI client, chosen with tabs in the first setup step.
     * type: connector = custom connector with request header, file = entry in a config file,
     * other = data for any other client
     * @return array key => array(type, config, label, title, text, steps[], note)
     */
    public function getClients() {
        // type, number of steps and whether there is a note, per client
        $aDefinition = array(
            'claude'      => array('connector', 5, true),
            'claude_code' => array('file', 3, true),
            'codex'       => array('file', 3, true),
            'other'       => array('other', 4, true),
        );
        $aConfigs = array('claude_code' => $this->getClaudeCodeConfig(), 'codex' => $this->getCodexConfig());
        $aClients = array();
        foreach ($aDefinition as $sKey => $aClient) {
            $sPrefix = 'ML_AIASSISTANT_CLIENT_'.strtoupper($sKey).'_';
            $aSteps = array();
            for ($i = 1; $i <= $aClient[1]; $i++) {
                $aSteps[] = $this->text($sPrefix.'STEP'.$i);
            }
            $aClients[$sKey] = array(
                'type'   => $aClient[0],
                'config' => isset($aConfigs[$sKey]) ? $aConfigs[$sKey] : '',
                'label'  => $this->text($sPrefix.'LABEL'),
                'title'  => $this->text($sPrefix.'TITLE'),
                'text'   => $this->text($sPrefix.'TEXT'),
                'steps'  => $aSteps,
                'note'   => $aClient[2] ? $this->text($sPrefix.'NOTE') : '',
            );
        }
        return $aClients;
    }

    /**
     * Entry for the Codex config.toml (Desktop, CLI and IDE read the same file).
     */
    public function getCodexConfig() {
        return '[mcp_servers.magnalister]'."\n"
            .'url = "'.self::SERVER_URL.'"'."\n\n"
            .'[mcp_servers.magnalister.http_headers]'."\n"
            .'Authorization = "Bearer '.$this->text('ML_AIASSISTANT_HEADER_TOKEN').'"';
    }

    /**
     * Entry for claude_desktop_config.json, for accounts without request headers in the connector dialog.
     */
    public function getClaudeDesktopConfig() {
        return $this->getMcpJsonConfig('streamable-http');
    }

    /**
     * Entry for .mcp.json; Claude Code does not accept "streamable-http" as type.
     */
    public function getClaudeCodeConfig() {
        return $this->getMcpJsonConfig('http');
    }

    protected function getMcpJsonConfig($sType) {
        return '{'."\n"
            .'  "mcpServers": {'."\n"
            .'    "magnalister": {'."\n"
            .'      "type": "'.$sType.'",'."\n"
            .'      "url": "'.self::SERVER_URL.'",'."\n"
            .'      "headers": {'."\n"
            .'        "Authorization": "Bearer '.$this->text('ML_AIASSISTANT_HEADER_TOKEN').'"'."\n"
            .'      }'."\n"
            .'    }'."\n"
            .'  }'."\n"
            .'}';
    }

    /**
     * Shop system specific hint, e.g. the Shopware MCP server that can be connected in addition.
     * @return array empty if there is nothing for the current shop system
     */
    public function getShopExtra() {
        $sShop = MLShop::gi()->getShopSystemName();
        if (!in_array($sShop, array('shopware6', 'shopwarecloud'))) {
            return array();
        }
        return array(
            'title'     => $this->text('ML_AIASSISTANT_SHOPWARE_TITLE'),
            'text'      => $this->text('ML_AIASSISTANT_SHOPWARE_TEXT'),
            'question'  => $this->text('ML_AIASSISTANT_SHOPWARE_QUESTION'),
            'setup'     => $this->text('ML_AIASSISTANT_SHOPWARE_SETUP'),
            'guideUrl'    => self::SHOPWARE_MCP_GUIDE_URL,
            'guideButton' => $this->text('ML_AIASSISTANT_SHOPWARE_GUIDE'),
            'mcpUrl'      => $this->getShopUrl().'/api/_mcp',
        );
    }

    /**
     * Address of the shop (Shopware 6: from the current request, Shopware Cloud: as registered with the app)
     * @return string placeholder if unknown
     */
    protected function getShopUrl() {
        try {
            $sUrl = rtrim((string)MLHttp::gi()->getBaseUrl(), '/');
        } catch (Exception $oEx) {
            $sUrl = '';
        }
        return $sUrl === '' ? '<Shop-URL>' : $sUrl;
    }

    protected function text($sKey) {
        return MLI18n::gi()->get($sKey);
    }

}
