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

MLI18n::gi()->formfields_walmart__lang = 'Langue';
MLI18n::gi()->{'formfields_walmart__orderstatus.open'} = 'Statut de commande (Boutique)';
// Config › Orders › Order status sync
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__label'} = 'Synchronisation du statut';
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__help'} = 'Automatique : magnalister vérifie régulièrement vos commandes Walmart dans la boutique. Une commande qui reçoit le statut « Confirmer l\'expédition avec » est confirmée comme expédiée sur Walmart, avec le transporteur et le numéro de suivi de la commande ; une commande qui reçoit le statut « Annuler la commande avec » est annulée sur Walmart. Confirmez les expéditions sans tarder : Walmart annule les commandes qui ne sont pas expédiées à temps.';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__label'} = 'Confirmer l\'expédition avec';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__help'} = 'Le statut de la boutique qui confirme sur Walmart l\'expédition de la commande entière. Walmart exige un numéro de suivi : saisissez-le dans la commande avant de lui donner ce statut.';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__label'} = 'Transporteur';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__help'} = 'Walmart n\'accepte que les transporteurs de sa liste. Choisissez un transporteur Walmart pour toutes les commandes, associez les modes d\'expédition de votre boutique à des transporteurs Walmart, reprenez le transporteur d\'un champ de la commande ou saisissez un nom exactement comme dans la liste de Walmart.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__label'} = 'Annuler la commande avec';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__help'} = 'Le statut de la boutique qui annule sur Walmart tous les articles ouverts de la commande. Walmart rembourse alors le client.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__label'} = 'Motif d\'annulation';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__hint'} = 'Avec « Rupture de stock », Walmart met le stock de l\'article à 0 jusqu\'à la prochaine synchronisation du stock.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__help'} = 'Walmart exige un motif pour chaque annulation. Choisissez « Fraude – arrêter l\'expédition » uniquement après avoir contacté Walmart au sujet de la commande.';

MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__label'} = 'Type de produit Walmart';
MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__help'} = 'Sélectionnez le type de produit Walmart (catégorie feuille) pour ce produit. Ses attributs obligatoires sont ensuite associés ci-dessous.';

// Apply form - details (one product, or the variants of one master)
MLI18n::gi()->{'formfields_walmart__prepare_description__label'} = 'Description<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_description__hint'} = 'Walmart « Site Description ». Le HTML simple est accepté (paragraphes, listes, gras).';
MLI18n::gi()->{'formfields_walmart__prepare_description__optional__checkbox__labelNegativ'} = 'Utilisez toujours la dernière version de la boutique en ligne';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__label'} = 'Image principale<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__hint'} = '';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__optional__checkbox__labelNegativ'} = 'Utilisez toujours la dernière version de la boutique en ligne';
MLI18n::gi()->{'formfields_walmart__prepare_images__label'} = 'Images<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_images__hint'} = 'Certains types de produit exigent un nombre minimum d\'images supplémentaires ; en dessous, la préparation échoue. Sélectionnez assez d\'images ou seulement l\'image principale.';
MLI18n::gi()->{'formfields_walmart__prepare_images__optional__checkbox__labelNegativ'} = 'Utilisez toujours la dernière version de la boutique en ligne';
// Config › Prepare (country of origin, lag time, key-features separator)
MLI18n::gi()->{'formfields_walmart__countryoforigin__label'} = 'Pays d\'origine';
MLI18n::gi()->{'formfields_walmart__countryoforigin__help'} = 'Valeur par défaut du formulaire de préparation. Liste des pays de Walmart ; la valeur ne peut plus être modifiée une fois l\'article créé chez Walmart.';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__label'} = 'Délai de préparation (jours)';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__help'} = 'Valeur par défaut du formulaire de préparation. 0 à 1 jour ; au-delà, l\'exemption de Walmart est nécessaire.';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__label'} = 'Séparateur des caractéristiques principales';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__help'} = 'Les caractéristiques principales sont reprises de la méta-description du produit et découpées à ce séparateur. « , » (virgule et espace) préserve les nombres comme « 1,000 mAh » ou « 10,5 cm ».';
