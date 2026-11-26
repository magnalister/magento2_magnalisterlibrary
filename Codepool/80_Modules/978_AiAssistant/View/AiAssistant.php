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
/** @var $this ML_AiAssistant_Controller_AiAssistant */
if (!class_exists('ML', false)) {
    throw new Exception();
}
$oI18n = MLI18n::gi();
$aExamples = $this->getExamples();
$aClients = $this->getClients();
$aShopExtra = $this->getShopExtra();
$blLive = $this->isSelfServiceLive();
$sCheck = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
?>
<div class="ml-ai" data-ml-ai>
    <section class="ml-ai-hero">
        <div class="ml-ai-hero-text">
            <span class="ml-ai-badge"><?php echo $oI18n->get('ML_AIASSISTANT_BADGE') ?></span>
            <h2><?php echo $oI18n->get('ML_AIASSISTANT_HEADLINE') ?> <span class="ml-ai-accent"><?php echo $oI18n->get('ML_AIASSISTANT_HEADLINE_ACCENT') ?></span></h2>
            <p class="ml-ai-lead"><?php echo $oI18n->get('ML_AIASSISTANT_LEAD') ?></p>
            <p class="ml-ai-included"><?php echo $sCheck ?><?php echo $oI18n->get('ML_AIASSISTANT_INCLUDED') ?></p>
            <p class="ml-ai-footnote"><?php echo $oI18n->get('ML_AIASSISTANT_INCLUDED_FOOTNOTE') ?></p>
            <div class="ml-ai-actions">
                <?php if (!$blLive) { ?>
                <a class="ml-ai-button ml-js-noBlockUi" href="<?php echo $this->getEarlyAccessUrl() ?>" target="_blank" rel="noopener"><?php echo $oI18n->get('ML_AIASSISTANT_CTA_REQUEST') ?> ↗</a>
                <?php } else { ?>
                <button type="button" class="ml-ai-button" data-ml-ai-scroll="ml-ai-setup"><?php echo $oI18n->get('ML_AIASSISTANT_CTA') ?></button>
                <?php } ?>
                <span class="ml-ai-clients"><?php echo $oI18n->get('ML_AIASSISTANT_CLIENTS_HINT') ?></span>
            </div>
        </div>

        <div class="ml-ai-chat" data-ml-ai-chat>
            <div class="ml-ai-chat-head">
                <img class="ml-ai-chat-logo" src="<?php echo MLHttp::gi()->getResourceUrl('images/magnalister_mark_t13.svg') ?>" alt="" width="28" height="28" />
                <b><?php echo $oI18n->get('ML_AIASSISTANT_PREVIEW_TITLE') ?></b>
                <span class="ml-ai-chat-tag"><?php echo $oI18n->get('ML_AIASSISTANT_PREVIEW_SAMPLE') ?></span>
            </div>
            <div class="ml-ai-chat-bodies">
            <?php $blFirst = true; foreach ($aExamples as $sKey => $aExample) { ?>
            <div class="ml-ai-chat-body" data-ml-ai-example="<?php echo $sKey ?>"<?php echo $blFirst ? '' : ' hidden' ?>>
                <p class="ml-ai-chat-question"><?php echo $aExample['question'] ?></p>
                <div class="ml-ai-chat-work">
                    <p class="ml-ai-chat-status" data-working="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_PREVIEW_WORKING'), ENT_QUOTES) ?>" data-done="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_PREVIEW_DONE'), ENT_QUOTES) ?>"><?php echo $oI18n->get('ML_AIASSISTANT_PREVIEW_DONE') ?></p>
                    <ul class="ml-ai-chat-steps">
                        <?php foreach ($aExample['steps'] as $sStep) { ?>
                        <li class="is-done"><span class="ml-ai-tick"><?php echo $sCheck ?></span><?php echo $sStep ?></li>
                        <?php } ?>
                    </ul>
                </div>
                <div class="ml-ai-chat-answer is-shown">
                    <ol class="ml-ai-chat-rows">
                        <?php foreach ($aExample['rows'] as $iRow => $aRow) { ?>
                        <li>
                            <span class="ml-ai-rank"><?php echo $iRow + 1 ?></span>
                            <span class="ml-ai-row-name"><b><?php echo $aRow[0] ?></b><small><?php echo $aRow[1] ?></small></span>
                            <span class="ml-ai-row-value"><?php echo $aRow[2] ?></span>
                        </li>
                        <?php } ?>
                    </ol>
                    <p class="ml-ai-chat-foot"><?php echo $aExample['foot'] ?></p>
                </div>
            </div>
            <?php $blFirst = false; } ?>
            </div>
            <div class="ml-ai-chips" role="group" aria-label="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_PREVIEW_ASK'), ENT_QUOTES) ?>">
                <span><?php echo $oI18n->get('ML_AIASSISTANT_PREVIEW_ASK') ?></span>
                <?php $blFirst = true; foreach ($aExamples as $sKey => $aExample) { ?>
                <button type="button" class="ml-ai-chip<?php echo $blFirst ? ' is-active' : '' ?>" data-ml-ai-show="<?php echo $sKey ?>" aria-pressed="<?php echo $blFirst ? 'true' : 'false' ?>"><?php echo $aExample['chip'] ?></button>
                <?php $blFirst = false; } ?>
            </div>
        </div>
    </section>

    <section class="ml-ai-section ml-ai-setup" id="ml-ai-setup">
        <h3><?php echo $oI18n->get($blLive ? 'ML_AIASSISTANT_SETUP_TITLE' : 'ML_AIASSISTANT_SETUP_TITLE_ACCEPTED') ?></h3>
        <p class="ml-ai-section-lead"><?php echo $oI18n->get('ML_AIASSISTANT_SETUP_LEAD') ?></p>

        <?php reset($aClients); $sFirstClient = key($aClients); ?>
        <ol class="ml-ai-steps">
            <li class="ml-ai-step">
                <?php if ($blLive) { ?>
                <h4><?php echo $oI18n->get('ML_AIASSISTANT_STEP_ACCESS_TITLE') ?></h4>
                <p><?php echo $oI18n->get('ML_AIASSISTANT_STEP_ACCESS_TEXT') ?></p>
                <ol class="ml-ai-substeps">
                    <li><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_STEP1') ?><?php if ($this->getCustomerId() !== '') { ?> <span class="ml-ai-customer"><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_CUSTOMER_ID') ?> <b><?php echo $this->getCustomerId() ?></b></span><?php } ?></li>
                    <li><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_STEP2') ?></li>
                    <li><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_STEP3') ?></li>
                </ol>
                <a class="ml-ai-button ml-ai-button-secondary ml-js-noBlockUi" href="<?php echo $this->getTokenUrl() ?>" target="_blank" rel="noopener"><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_BUTTON') ?> ↗</a>
                <p class="ml-ai-note"><?php echo $oI18n->get('ML_AIASSISTANT_ACCESS_NOTE') ?></p>
                <?php } else { ?>
                <h4><?php echo $oI18n->get('ML_AIASSISTANT_STEP_RECEIVE_TITLE') ?></h4>
                <p><?php echo $oI18n->get('ML_AIASSISTANT_STEP_RECEIVE_TEXT') ?></p>
                <p class="ml-ai-note"><?php echo $oI18n->get('ML_AIASSISTANT_STEP_RECEIVE_NOTE') ?></p>
                <?php } ?>
            </li>

            <li class="ml-ai-step">
                <h4><?php echo $oI18n->get('ML_AIASSISTANT_STEP_CHOOSE_TITLE') ?></h4>
                <p><?php echo $oI18n->get('ML_AIASSISTANT_STEP_CHOOSE_TEXT') ?></p>
                <div class="ml-ai-tabs" role="tablist">
                    <?php foreach ($aClients as $sKey => $aClient) { ?>
                    <button type="button" role="tab" class="ml-ai-tab<?php echo $sKey === $sFirstClient ? ' is-active' : '' ?>" id="ml-ai-tab-<?php echo $sKey ?>" aria-controls="ml-ai-panel-<?php echo $sKey ?>" aria-selected="<?php echo $sKey === $sFirstClient ? 'true' : 'false' ?>" data-ml-ai-tab="<?php echo $sKey ?>"><?php echo $aClient['label'] ?></button>
                    <?php } ?>
                </div>
            </li>

            <li class="ml-ai-step ml-ai-step-client">
                <?php foreach ($aClients as $sKey => $aClient) { ?>
                <div class="ml-ai-panel" role="tabpanel" id="ml-ai-panel-<?php echo $sKey ?>" aria-labelledby="ml-ai-tab-<?php echo $sKey ?>"<?php echo $sKey === $sFirstClient ? '' : ' hidden' ?>>
                    <h4><?php echo $aClient['title'] ?></h4>
                    <?php if ($sKey === 'codex') { ?>
                    <p class="ml-ai-note"><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_CODEX_CHATGPT') ?></p>
                    <?php } ?>
                    <p><?php echo $aClient['text'] ?></p>
                    <?php if ($aClient['type'] !== 'file') { ?>
                    <div class="ml-ai-connect">
                        <?php foreach (array_merge(array(
                            array($oI18n->get('ML_AIASSISTANT_SERVER_URL'), $this->getServerUrl(), true),
                        ), $aClient['type'] === 'connector' ? array(
                            array($oI18n->get('ML_AIASSISTANT_AUTHENTICATION'), 'No sign-in', false),
                        ) : array(), array(
                            array($oI18n->get('ML_AIASSISTANT_HEADER_NAME'), $this->getAuthHeader(), true),
                            array($oI18n->get('ML_AIASSISTANT_HEADER_VALUE'), 'Bearer '.$oI18n->get('ML_AIASSISTANT_HEADER_TOKEN'), false),
                        )) as $aRow) { ?>
                        <div class="ml-ai-copy">
                            <span class="ml-ai-copy-label"><?php echo $aRow[0] ?></span>
                            <code><?php echo $aRow[1] ?></code>
                            <?php if ($aRow[2]) { ?>
                            <button type="button" class="ml-ai-copy-button" data-ml-ai-copy="<?php echo htmlspecialchars($aRow[1], ENT_QUOTES) ?>" data-copied="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_COPIED'), ENT_QUOTES) ?>"><?php echo $oI18n->get('ML_AIASSISTANT_COPY') ?></button>
                            <?php } ?>
                        </div>
                        <?php } ?>
                    </div>
                    <?php } else { ?>
                    <div class="ml-ai-code">
                        <pre><code><?php echo htmlspecialchars($aClient['config']) ?></code></pre>
                        <button type="button" class="ml-ai-copy-button" data-ml-ai-copy="<?php echo htmlspecialchars($aClient['config'], ENT_QUOTES) ?>" data-copied="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_COPIED'), ENT_QUOTES) ?>"><?php echo $oI18n->get('ML_AIASSISTANT_COPY') ?></button>
                    </div>
                    <?php } ?>
                    <ol class="ml-ai-substeps">
                        <?php foreach ($aClient['steps'] as $sStep) { ?>
                        <li><?php echo $sStep ?></li>
                        <?php } ?>
                    </ol>
                    <?php if ($aClient['note'] !== '') { ?>
                    <p class="ml-ai-note"><?php echo $aClient['note'] ?></p>
                    <?php } ?>
                    <?php if ($aClient['type'] === 'connector') { ?>
                    <details class="ml-ai-alt">
                        <summary><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_CLAUDE_FILE_SUMMARY') ?></summary>
                        <p><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_CLAUDE_FILE_TEXT') ?></p>
                        <div class="ml-ai-code">
                            <pre><code><?php echo htmlspecialchars($this->getClaudeDesktopConfig()) ?></code></pre>
                            <button type="button" class="ml-ai-copy-button" data-ml-ai-copy="<?php echo htmlspecialchars($this->getClaudeDesktopConfig(), ENT_QUOTES) ?>" data-copied="<?php echo htmlspecialchars($oI18n->get('ML_AIASSISTANT_COPIED'), ENT_QUOTES) ?>"><?php echo $oI18n->get('ML_AIASSISTANT_COPY') ?></button>
                        </div>
                        <ol class="ml-ai-substeps">
                            <?php foreach (array(1, 2, 3) as $iStep) { ?>
                            <li><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_CLAUDE_FILE_STEP'.$iStep) ?></li>
                            <?php } ?>
                        </ol>
                        <p class="ml-ai-note"><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_CLAUDE_FILE_NOTE') ?></p>
                    </details>
                    <?php } ?>
                </div>
                <?php } ?>
                <p class="ml-ai-hint"><?php echo $oI18n->get('ML_AIASSISTANT_CLIENT_HINT') ?></p>
            </li>

            <li class="ml-ai-step ml-ai-step-client">
                <h4><?php echo $oI18n->get('ML_AIASSISTANT_STEP_ASK_TITLE') ?></h4>
                <p><?php echo $oI18n->get('ML_AIASSISTANT_STEP_ASK_TEXT') ?></p>
                <p class="ml-ai-bubble"><?php echo $oI18n->get('ML_AIASSISTANT_STEP_ASK_QUESTION') ?></p>
            </li>
        </ol>
    </section>

    <?php if (!empty($aShopExtra)) { ?>
    <section class="ml-ai-section ml-ai-extra">
        <h3><?php echo $aShopExtra['title'] ?></h3>
        <p class="ml-ai-section-lead"><?php echo $aShopExtra['text'] ?></p>
        <p class="ml-ai-bubble"><?php echo $aShopExtra['question'] ?></p>
        <p class="ml-ai-extra-setup"><?php echo $aShopExtra['setup'] ?></p>
        <code class="ml-ai-extra-url"><?php echo htmlspecialchars($aShopExtra['mcpUrl'], ENT_QUOTES) ?></code>
        <p><a class="ml-ai-button ml-ai-button-secondary ml-js-noBlockUi" href="<?php echo $aShopExtra['guideUrl'] ?>" target="_blank" rel="noopener"><?php echo $aShopExtra['guideButton'] ?> ↗</a></p>
    </section>
    <?php } ?>

    <section class="ml-ai-section ml-ai-trust">
        <h3><?php echo $oI18n->get('ML_AIASSISTANT_TRUST_TITLE') ?></h3>
        <div class="ml-ai-trust-grid">
            <?php foreach (array(
                'DATA' => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
                'CUSTOMERS' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/><path d="M3 3l18 18"/>',
                'CHANGES' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
            ) as $sKey => $sIcon) { ?>
            <div class="ml-ai-trust-card">
                <span class="ml-ai-trust-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?php echo $sIcon ?></svg></span>
                <h4><?php echo $oI18n->get('ML_AIASSISTANT_TRUST_'.$sKey.'_TITLE') ?></h4>
                <p><?php echo $oI18n->get('ML_AIASSISTANT_TRUST_'.$sKey.'_TEXT') ?></p>
            </div>
            <?php } ?>
        </div>
    </section>

    <p class="ml-ai-feedback"><?php echo $oI18n->get('ML_AIASSISTANT_FEEDBACK') ?></p>
</div>
