<?php
/**
 * Configuration e-mail — Izicasa
 * Modifiez l'adresse destinataire avant la mise en production.
 */
return [
    // Adresse qui reçoit les messages du formulaire
    'recipient' => 'contact@izicasasn.com',

    // Expéditeur affiché (domaine aligné avec votre hébergement)
    'from_email' => 'noreply@izicasasn.com',
    'from_name'  => 'Izicasa Sénégal — Site web',

    // Préfixe de l'objet du mail
    'subject_prefix' => '[Contact Izicasa]',

    // true = écrit dans logs/contact.log au lieu d'envoyer
    // En local (localhost), le mode debug s'active automatiquement si laissé à false
    'debug' => false,
];
