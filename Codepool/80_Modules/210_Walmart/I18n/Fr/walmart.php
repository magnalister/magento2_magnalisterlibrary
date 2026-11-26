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

MLI18n::gi()->sModuleNameWalmart = 'Walmart';
MLI18n::gi()->walmart_prepare_apply = 'Créer de nouveaux produits';

// Authentication / token widget
MLI18n::gi()->{'formfields_walmart__oauth.token'} = 'Connexion Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_NEW = 'Se connecter à Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_CONNECTED = 'Connecté à Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_RECONNECT = 'Se reconnecter à Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_DISCONNECT = 'Se déconnecter de Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TITLE = 'Se déconnecter de Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TEXT = '<p>magnalister supprime la connexion avec ce compte vendeur Walmart. L\'envoi des produits, la mise à jour des prix et des stocks et l\'importation des commandes s\'arrêtent jusqu\'à une nouvelle connexion.</p><p><strong>Vos articles restent en ligne sur Walmart, mais leur stock et leur prix ne sont plus mis à jour.</strong></p><p>Walmart conserve l\'accès de l\'application magnalister jusqu\'à ce que vous la supprimiez dans Walmart Seller Center (Apps). Vos produits préparés et vos réglages dans magnalister sont conservés.</p>';
MLI18n::gi()->ML_WALMART_DISCONNECT_ERROR = 'La connexion avec Walmart n\'a pas pu être supprimée. Veuillez réessayer.';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRED = 'Votre autorisation Walmart a expiré. Veuillez vous reconnecter.';
MLI18n::gi()->ML_WALMART_ORDERS_SANDBOX_ACTIVE = 'Cette boutique utilise le sandbox de commandes Walmart : les commandes sont importées depuis l\'environnement de test et y sont envoyées. Les commandes Walmart réelles ne sont pas importées. Les articles, les prix et les stocks ne sont pas concernés.';
MLI18n::gi()->ML_WALMART_AUTH_WARNING_EXPIRING_SOON = 'Votre autorisation Walmart expire bientôt. Veuillez vous reconnecter à temps.';
MLI18n::gi()->ML_WALMART_AUTH_DAYS_REMAINING = '%d jours restants';
MLI18n::gi()->ML_WALMART_AUTH_HOURS_REMAINING = '%d heures restantes';
MLI18n::gi()->ML_WALMART_STATUS_CONNECTED = 'Connecté';
MLI18n::gi()->ML_WALMART_MODE_SANDBOX = 'Sandbox';
MLI18n::gi()->ML_WALMART_MODE_PRODUCTION = 'Production';
MLI18n::gi()->ML_WALMART_AUTH_SELLER_ID = 'ID vendeur';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRES_AT = 'Autorisation valable jusqu\'au';
MLI18n::gi()->ML_WALMART_ERROR_CODE = 'Code d\'erreur';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES = 'Import des types de produits Walmart';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES_SUCCESS = 'Import des types de produits terminé';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL = 'Type de produit Walmart';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_PLACEHOLDER = 'Rechercher, p. ex. draps';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_HINT = 'Saisissez au moins 2 lettres.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_COUNT = '{#count#} résultats';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_MORE = 'Les {#count#} premiers résultats sont affichés - précisez votre recherche.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_NONE = 'Aucun type de produit trouvé. Essayez un autre mot ou parcourez toutes les catégories.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE = 'Parcourir toutes les catégories';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE_HIDE = 'Masquer toutes les catégories';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_CHOOSE_OTHER = 'Choisir un autre type de produit …';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_USE = 'Utiliser {#name#}';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_RECENT = 'Utilisés récemment';

// Apply form - field errors and prepare-form texts
MLI18n::gi()->ML_WALMART_ERROR_WRONG_MSRP = 'Le prix de vente conseillé doit être un nombre supérieur ou égal à 0, par ex. 19.99.';
MLI18n::gi()->ML_WALMART_ERROR_WRONG_SHIPPINGWEIGHT = 'Le poids d\'expédition doit être un nombre supérieur à 0 (livres), par ex. 1.5, ou un nombre avec son unité, par ex. 0.5 kg.';
MLI18n::gi()->ML_WALMART_ERROR_BARCODE_PER_VARIANT = 'Chaque variante a besoin de son propre code-barres : associez un champ de la boutique contenant le code de chaque variante au lieu d\'une valeur fixe.';
MLI18n::gi()->ML_WALMART_ERROR_COUNTRY_LIST_UNAVAILABLE = 'La liste des pays de Walmart n\'a pas pu être chargée. Veuillez réessayer plus tard.';
MLI18n::gi()->ML_WALMART_ERROR_NOT_CONNECTED = 'Veuillez d\'abord vous connecter à Walmart.';
MLI18n::gi()->walmart_prepareform_category = 'Veuillez sélectionner un type de produit Walmart.';
MLI18n::gi()->walmart_prepare_please_select = '- veuillez choisir -';
MLI18n::gi()->walmart_upload_explanation = 'Veuillez noter que le téléchargement s\'effectue en arrière-plan : magnalister envoie vos articles à Walmart dans un flux, et il peut s\'écouler jusqu\'à une heure avant qu\'ils soient visibles dans l\'inventaire magnalister.<br>En cas de problème avec un produit, vous trouverez plus d\'informations dans le journal des erreurs.<br><br>Les nouveaux articles passent ensuite par la vérification de Walmart, qui peut prendre jusqu\'à 48 heures avant leur publication.';
MLI18n::gi()->walmart_gtinexemption_title = 'Exemptions GTIN';
MLI18n::gi()->walmart_gtinexemption_producttype = 'Type de produit';
MLI18n::gi()->walmart_gtinexemption_brand = 'Marque';
MLI18n::gi()->walmart_gtinexemption_status = 'Statut';
MLI18n::gi()->walmart_gtinexemption_reason = 'Motif';
MLI18n::gi()->walmart_gtinexemption_submitted = 'Soumise (UTC)';
MLI18n::gi()->walmart_gtinexemption_none = 'magnalister n\'a encore enregistré aucune décision d\'exemption GTIN pour ce type de produit et cette marque.';
MLI18n::gi()->walmart_gtinexemption_status_approved = 'Approuvée';
MLI18n::gi()->walmart_gtinexemption_status_denied = 'Refusée';
MLI18n::gi()->walmart_gtinexemption_status_processing = 'En cours d\'examen';
MLI18n::gi()->walmart_gtinexemption_status_needs_info = 'Informations requises';
MLI18n::gi()->walmart_gtinexemption_status_closed = 'Clôturée';

// Order details (walmart.php is loaded on every page, also the shop's order details)
MLI18n::gi()->ML_WALMART_TAX_BY_WALMART = 'Taxe de vente gérée par Walmart';
MLI18n::gi()->ML_WALMART_ORDER_STATUS = 'Dernier statut Walmart connu';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CREATED = 'Créée';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_ACKNOWLEDGED = 'Confirmée';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_SHIPPED = 'Expédiée';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_DELIVERED = 'Livrée';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CANCELLED = 'Annulée';

// Cancellation reasons (Config › Orders › Order status sync)
MLI18n::gi()->walmart_cancelreason_out_of_stock = 'Rupture de stock';
MLI18n::gi()->walmart_cancelreason_pricing_error = 'Erreur de prix';
MLI18n::gi()->walmart_cancelreason_address_not_serviceable = 'Adresse non desservie';
MLI18n::gi()->walmart_cancelreason_fraud_stop_shipment = 'Fraude – arrêter l\'expédition';
MLI18n::gi()->walmart_config_carrier_matching_incomplete = 'Association des transporteurs : chaque ligne a besoin d\'un transporteur Walmart et d\'un mode d\'expédition de la boutique.';
// Title of the prepare form's block for the fields every item needs whatever its product type.
MLI18n::gi()->walmart_prepare_category_independent_title = 'Attributs pour tous les types de produits';
