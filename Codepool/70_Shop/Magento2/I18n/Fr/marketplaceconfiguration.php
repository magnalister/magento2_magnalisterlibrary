<?php

MLI18n::gi()->{'form_config_orderimport_exchangerate_update_help'} = 'Si la devise utilisé dans votre boutique en ligne est différente de celle de la place de marché, magnalister calcule le taux de change par rapport au taux que vous avez défini dans votre boutique en ligne. <br>
<br>
En activant cette fonction, le taux de change actuel défini par "alphavantage" sera appliqué à vos articles. Les prix dans votre boutique en ligne seront également mis à jour.<br>
<br>
L’activation et la désactivation de cette fonction prend effet toutes les heures.<br>
<br>
Les fonctions suivantes provoqueront une actualisation du taut de change :
<ul>
<li>Importation des commandes</li>
<li>Préparer les articles</li>
<li>Charger les articles</li>
<li>Synchronisation des prix et des stocks</li>
</ul>
<b>Avertissement :</b> RedGecko GmbH n\'assume aucune responsabilité quand à l\'exactitude du taux de change. Veuillez vérifier en contrôlant les prix de vos articles sur la place de marché.            ';
MLI18n::gi()->{'form_config_orderimport_exchangerate_update_alert'} = 'Si la devise utilisé dans votre boutique en ligne est différente de celle de la place de marché, magnalister calcule le taux de change par rapport au taux que vous avez défini dans votre boutique en ligne. <br>
<br>
En activant cette fonction, le taux de change actuel défini par "alphavantage" sera appliqué à vos articles. Les prix dans votre boutique en ligne seront également mis à jour.<br>
<br>
L’activation et la désactivation de cette fonction prend effet toutes les heures.<br>
<br>
Les fonctions suivantes provoqueront une actualisation du taut de change :
<ul>
<li>Importation des commandes</li>
<li>Préparer les articles</li>
<li>Charger les articles</li>
<li>Synchronisation des prix et des stocks</li>
</ul>
<b>Avertissement :</b> RedGecko GmbH n\'assume aucune responsabilité quand à l\'exactitude du taux de change. Veuillez vérifier en contrôlant les prix de vos articles sur la place de marché.            ';
MLI18n::gi()->{'global_config_price_field_price.discountmode_label'} = 'Mode de rabais';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_label'} = 'Classe de taxe pour les produits hors boutique';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_help'} = 'Sélectionnez la classe de taxe à utiliser pour les produits non trouvés dans la boutique. Ce paramètre fonctionne avec les données d\'adresse de livraison et de facturation de la commande, permettant à Magento de calculer la taxe en fonction du pays de destination grâce à sa fonctionnalité de calcul de taxe intégrée. Les classes de taxe produit dans Magento peuvent être trouvées et définies ici: <br/>
Stores > Taxes > Règles fiscales';
MLI18n::gi()->{'formfields__mwst.fallback__label'} = 'TVA de secours sur les articles hors boutique';
MLI18n::gi()->{'formfields__mwst.fallback__hint'} = 'Le taux de TVA de secours (en %) à appliquer aux articles hors boutique lors des importations de commandes, si la TVA ne peut pas être calculée à partir de l\'adresse de livraison, de l\'adresse de facturation et de la classe de taxe du produit.';
MLI18n::gi()->{'formfields__mwst.fallback__help'} = '
        Ce taux de TVA de secours est utilisé pour les articles hors boutique lors des importations de commandes si la TVA ne peut pas être déterminée à partir de l\'adresse de livraison, de l\'adresse de facturation et de la classe de taxe du produit.<br />
        <br />
        Si le calcul de la TVA n\'est pas possible parce que l\'article n\'est pas trouvé dans la boutique en ligne ou que les informations fiscales nécessaires sont manquantes, magnalister appliquera le taux de secours spécifié ici.<br />
        <br />
        Cela garantit qu\'un taux de taxe est toujours appliqué, même lorsque les places de marché ne fournissent pas suffisamment de détails sur la TVA lors de l\'importation de commandes.
    ';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_empty_value'} = 'Toujours utiliser la valeur de repli';