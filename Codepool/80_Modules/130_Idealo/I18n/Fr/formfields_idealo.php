<?php

MLI18n::gi()->{'formfields__quantity__help'} = '{#setting:currentMarketplaceName#} n\'autorise, que la quantité de stock "disponible" ou "non disponible". Indiquez si l\'article doit être offert en fonction de l\'inventaire de votre magasin.<br /><br />Pour éviter les surventes, vous pouvez utiliser la valeur «prendre en charge le stock de la boutique, moins, la valeur du champ ci-contre» et donner une valeur de reserve dans le champ mentionné.<br /><br />Exemple : Stock en boutique : 10 (articles) → valeur entrée: 2 (articles) → Stock alloué à {#setting:currentMarketplaceName#}: 8 (articles).<br /><br />Note: Si, vous voulez que les articles inactifs, indépendamment des quantités disponibles, aient sur le marché une valeur de stock "0", veuillez procéder comme suit:<br /<br />Cliquez sur les onglets “Configuration” → “Synchronisation”;<br />Rubrique “Synchronisation des Inventaires" → "Variation du stock boutique";<br />Activez dans la liste de choix "synchronisation automatique via CronJob",<br />Cliquez sur l’onglet "Configuration globale", Rubrique “Inventaire”,<br />activez<br />"Si le statut du produit est placé comme étant inactif, le niveau des stocks sera alors enregistré comme quantité 0".';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__COD'} = 'paiement à la livraison';
MLI18n::gi()->{'formfields_idealo__shippingmethod__values__Spedition'} = 'entreprise de transport';
MLI18n::gi()->{'formfields_idealo__prepare_title__label'} = 'Titre';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__SKRILL'} = 'Skrill';
MLI18n::gi()->{'formfields_idealo__shippingmethod__values__Paketdienst'} = 'service de colis';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__PAYPAL'} = 'PayPal';
MLI18n::gi()->{'formfields_idealo__shippingcostmethod__values____ml_weight'} = 'Frais d\'expédition = articles poids';
MLI18n::gi()->{'formfields_idealo__shippingmethod__help'} = 'Spécifiez la méthode d\'expédition qui sera utilisée pour vos devis d\'achat direct.';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__1-3days__title'} = '1-3 journées';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__BILL'} = 'facture';
MLI18n::gi()->{'formfields_idealo__prepare_image__label'} = 'Images de produits';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__CREDITCARD'} = 'carte de crédit';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__GIROPAY'} = 'Giropay';
MLI18n::gi()->{'formfields_idealo__prepare_description__label'} = 'Description';
MLI18n::gi()->{'formfields_idealo__shippingtime__optional__checkbox__labelNegativ'} = 'toujours reprendre de la configuration';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values____ml_lump__title'} = 'Forfait (dans le champs de droite)';
MLI18n::gi()->{'formfields_idealo__prepare_image__optional__checkbox__labelNegativ'} = '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}';
MLI18n::gi()->{'formfields_idealo__shippingmethod__values__Download'} = 'Téléchargement';
MLI18n::gi()->stocksync_tomarketplace_marketplace_additional_li = '
    <li>Comme {#setting:currentMarketplaceName#} ne conna&icirc;t que "disponible" ou "indisponible" pour vos offres, il est tenu compte ici :<br><br>Quantit&eacute; en stock magasin &gt; 0 = disponible sur {#setting:currentMarketplaceName#}<br>Quantit&eacute; en stock magasin &lt; 1 = non disponible sur {#setting:currentMarketplaceName#}</li>
';
MLI18n::gi()->{'formfields_idealo__paymentmethod__label'} = 'Mode de payement <span class="bull">•</span>';
MLI18n::gi()->{'formfields_idealo__prepare_description__optional__checkbox__labelNegativ'} = '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}';
MLI18n::gi()->{'formfields_idealo__shippingmethodandcost__label'} = 'Frais d\'expédition';
MLI18n::gi()->{'formfields_idealo__shippingmethodandcost__optional__checkbox__labelNegativ'} = 'toujours reprendre de la configuration';
MLI18n::gi()->{'formfields_idealo__shippingmethodandcostprepare__label'} = 'Frais d\'expédition';
MLI18n::gi()->{'formfields_idealo__shippingmethodandcostprepare__help'} = 'Veuillez indiquer ici les frais d\'expédition par défaut. Vous pouvez ensuite ajuster les valeurs pour les articles sélectionnés dans le formulaire de préparation.';
MLI18n::gi()->{'formfields_idealo__currency__hint'} = '';
MLI18n::gi()->{'formfields_idealo__shippingcostmethod__values____ml_lump'} = '{#i18n:ML_COMPARISON_SHOPPING_LABEL_LUMP#}';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__PRE'} = 'paiement anticipé';
MLI18n::gi()->{'formfields_idealo__campaignlink__label'} = 'Lien de la campagne';
MLI18n::gi()->{'formfields_idealo__campaignparametername__label'} = 'Nom du paramètre de campagne';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__3days__title'} = '3 journées';
MLI18n::gi()->{'formfields_idealo__currency__label'} = 'Monnaie';
MLI18n::gi()->{'formfields_idealo__shippingtime__label'} = 'délai de livraison';
MLI18n::gi()->{'formfields_idealo__shippingcountry__label'} = 'Expédié vers';
MLI18n::gi()->{'formfields_idealo__prepare_title__optional__checkbox__labelNegativ'} = '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}';
MLI18n::gi()->{'formfields_idealo__prepare_image__hint'} = 'Maximal 3 images';
MLI18n::gi()->{'formfields_idealo__paymentmethod__help'} = '
            indiquez les modes de paiement standard souhaités sur idealo et pour l\'achat direct (multiple possible sélection).<br />
            Sous "préparer les produits", vous pouvez, à tout moment et individuellement, ajuster les modes de paiement  par produit.<br />
            <br />
            Note: {#setting:currentMarketplaceName#} n\'autorise pour l\'achat direct, que le paiement avec PayPal, le transfert instantané ou les cartes de crédit.<br />
            Le mode de paiement, que vous avez sélectionné pour l\'achat direct, sera également affiché sur idealo.
        ';
MLI18n::gi()->{'formfields_idealo__shippingmethodandcost__help'} = 'Indiquez ici les frais de port forfaitaires pour vos articles en euros.';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__SOFORT'} = 'Sofort&uuml;berweisung';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__4-6days__title'} = '4-6 journées';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__CLICKBUY'} = 'Click&Buy';
MLI18n::gi()->{'formfields_idealo__paymentmethod__values__BANKENTER'} = 'prélèvement bancaire';
MLI18n::gi()->{'formfields_idealo__campaignlink__help'} = 'Pour créer un lien de campagne qui puisse faire l\'objet d\'un suivi spécifique, veuillez saisir une chaîne de caractères sans caractères spéciaux (par ex. trémas, signes de ponctuation et espaces), comme par exemple "toutdoitdisparaitre".';
MLI18n::gi()->{'formfields_idealo__campaignparametername__help'} = 'Vous pouvez définir ici le nom du paramètre utilisé pour le lien de campagne dans l’URL. Si aucune valeur personnalisée n’est spécifiée, "mlcampaign" sera utilisé par défaut. Veuillez saisir une chaîne sans caractères spéciaux (par exemple, sans accents, signes de ponctuation ou espaces), comme "campagne1".';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__2-3days__title'} = '2-3 journées';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__immediately__title'} = 'immédiatement';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__24h__title'} = '24 heures';
MLI18n::gi()->{'formfields_idealo__shippingtimeproductfield__label'} = 'délai de livraison (matching)';
MLI18n::gi()->{'formfields_idealo__depositmethod__label'} = 'Consigne / D&eacute;p&ocirc;t';
MLI18n::gi()->{'formfields_idealo__depositmethod__help'} = 'Si vos produits contiennent un montant de consigne l&eacute;galement requis (par exemple, consigne de batterie selon &sect;19 BattG-DG), vous pouvez configurer la consigne ici.<br />S&eacute;lectionnez &laquo;Consigne forfaitaire &agrave; partir du champ texte&raquo; et saisissez le montant dans le champ de droite, ou s&eacute;lectionnez un attribut de la boutique &agrave; partir duquel la valeur sera lue automatiquement.';
MLI18n::gi()->{'formfields_idealo__deposittype__firstoption'} = 'ne pas appliquer';
MLI18n::gi()->{'formfields_idealo__deposittype__group_attributes'} = 'Lire la consigne &agrave; partir d\'un attribut de la boutique';
MLI18n::gi()->{'formfields_idealo__deposittype__group_additional'} = 'Options suppl&eacute;mentaires';
MLI18n::gi()->{'formfields_idealo__deposittype__option_freetext'} = 'Consigne forfaitaire &agrave; partir du champ texte';
MLI18n::gi()->{'formfields_idealo__depositmethod_freetext__label'} = 'Consigne:';
MLI18n::gi()->{'formfields_idealo__prepare_deposit__label'} = 'Consigne / D&eacute;p&ocirc;t';
MLI18n::gi()->{'formfields_idealo__prepare_deposit__help'} = 'Montant de la consigne en euros (par exemple 7.50). Laissez vide si aucune consigne ne s\'applique.';
MLI18n::gi()->{'formfields_idealo__prepare_deposit__optional__checkbox__labelNegativ'} = 'toujours reprendre de la configuration';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__1-2days__title'} = '1-2 journées';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__4weeks__title'} = '4 semaines';
MLI18n::gi()->{'formfields_idealo__access.inventorypath__label'} = 'Lien vers votre fichier CSV';
MLI18n::gi()->{'formfields_idealo__access.inventorypath__help'} = '
    <strong>Information sur le flux CSV</strong><br /><br />
    Le lien CSV affich&eacute; ici est le flux de donn&eacute;es &agrave; fournir &agrave; idealo.<br />
    Veuillez saisir cette URL dans votre compte marchand idealo dans la section &laquo;&nbsp;Flux de donn&eacute;es&nbsp;&raquo; ou &laquo;&nbsp;Donn&eacute;es produits&nbsp;&raquo;.<br /><br />
    <strong>Exigences de format</strong>
    <ul>
        <li>S&eacute;parateur&nbsp;: |</li>
        <li>Encodage&nbsp;: UTF-8</li>
        <li>Les prix doivent utiliser un point comme s&eacute;parateur d&eacute;cimal (ex. 199.99)</li>
        <li>Le flux doit &ecirc;tre accessible publiquement et est r&eacute;cup&eacute;r&eacute; r&eacute;guli&egrave;rement par idealo</li>
    </ul>
';
MLI18n::gi()->{'formfields_idealo__shippingtimetype__values__3-5days__title'} = '3-5 journées';
MLI18n::gi()->{'formfields_idealo__shippingmethod__label'} = 'Mode d\'expédition';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__label'} = 'État de l\'article';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__help'} = 'Sélectionnez l\'état de vos articles. Cette valeur est transmise à idealo en tant que "conditionType" (par défaut : Neuf). Vous pouvez l\'ajuster individuellement pour les articles sélectionnés lors de la préparation des produits.';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__values__NEW'} = 'Neuf';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__values__AS_NEW'} = 'Comme neuf';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__values__REFURBISHED'} = 'Reconditionné';
MLI18n::gi()->{'formfields_idealo__itemconditiontype__values__USED'} = 'Occasion';
MLI18n::gi()->{'formfields_idealo__itemcondition__label'} = 'État spécifique';
MLI18n::gi()->{'formfields_idealo__itemcondition__help'} = 'Précisez un état plus détaillé. Cette valeur est transmise à idealo en tant que "condition" (par défaut : Excellent) et est généralement pertinente pour les articles d\'occasion ou reconditionnés.';
MLI18n::gi()->{'formfields_idealo__itemcondition__values__EXCELLENT'} = 'Excellent';
MLI18n::gi()->{'formfields_idealo__itemcondition__values__VERY_GOOD'} = 'Très bon';
MLI18n::gi()->{'formfields_idealo__itemcondition__values__GOOD'} = 'Bon';
MLI18n::gi()->{'formfields_idealo__itemcondition__values__ACCEPTABLE'} = 'Acceptable';
MLI18n::gi()->{'formfields_idealo__freereturndays__label'} = 'Retours gratuits (jours)';
MLI18n::gi()->{'formfields_idealo__freereturndays__help'} = 'Nombre de jours pendant lesquels le retour est gratuit. Transmis à idealo en tant que "freeReturnDays" (p. ex. 14). Prérempli ici et ajustable par article lors de la préparation.';
MLI18n::gi()->{'formfields_idealo__eecspectrum__label'} = 'Spectre d\'efficacité énergétique';
MLI18n::gi()->{'formfields_idealo__eecspectrum__help'} = 'L\'échelle de l\'étiquette énergétique. Transmise à idealo en tant que "eec_spectrum" (p. ex. A-G). Préremplie ici et ajustable par article lors de la préparation.';
MLI18n::gi()->{'formfields_idealo__eecefficiencyclass__label'} = 'Classe d\'efficacité énergétique';
MLI18n::gi()->{'formfields_idealo__eecefficiencyclass__help'} = 'La classe d\'efficacité énergétique du produit. Transmise à idealo en tant que "eec_efficiencyClass" (p. ex. A).';
MLI18n::gi()->{'formfields_idealo__eeclabelurl__label'} = 'Lien vers l\'étiquette énergétique';
MLI18n::gi()->{'formfields_idealo__eeclabelurl__help'} = 'Lien vers l\'image de l\'étiquette énergétique. Transmis à idealo en tant que "eec_labelUrl".';
MLI18n::gi()->{'formfields_idealo__eecdatasheeturl__label'} = 'Lien vers la fiche technique';
MLI18n::gi()->{'formfields_idealo__eecdatasheeturl__help'} = 'Lien vers la fiche technique du produit. Transmis à idealo en tant que "eec_dataSheetUrl".';
MLI18n::gi()->{'formfields_idealo__eecversion__label'} = 'Version EEK';
MLI18n::gi()->{'formfields_idealo__eecversion__help'} = 'La version de l\'étiquette d\'efficacité énergétique. Transmise à idealo en tant que "eec_version" (p. ex. 0).';
MLI18n::gi()->{'formfields_idealo__freereturndaysprepare__label'} = 'Retours gratuits (jours)';
MLI18n::gi()->{'formfields_idealo__freereturndaysprepare__help'} = 'Nombre de jours pendant lesquels le retour est gratuit. Transmis à idealo en tant que "freeReturnDays" (p. ex. 14).';
MLI18n::gi()->{'formfields_idealo__eecspectrumprepare__label'} = 'Spectre d\'efficacité énergétique';
MLI18n::gi()->{'formfields_idealo__eecspectrumprepare__help'} = 'L\'échelle de l\'étiquette énergétique. Transmise à idealo en tant que "eec_spectrum" (p. ex. A-G).';
