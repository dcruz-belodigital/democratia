<?php

declare(strict_types=1);

return [

    'greeting' => 'Olá :name,',
    'salutation' => 'Obrigado por utilizar a :app.',

    'verify_email' => [
        'subject' => 'Confirme o seu endereço de email na :app',
        'line' => 'Confirme o seu endereço de email para poder criar votações e votar.',
        'action' => 'Confirmar endereço de email',
        'footer' => 'Se não criou uma conta, não é necessária qualquer ação.',
    ],

    'reset_password' => [
        'subject' => 'Recuperar a sua palavra-passe da :app',
        'line' => 'Recebe este email porque foi pedida a recuperação da palavra-passe da sua conta.',
        'action' => 'Recuperar palavra-passe',
        'expiry' => 'Esta ligação expira dentro de :count minutos.',
        'footer' => 'Se não pediu a recuperação da palavra-passe, não é necessária qualquer ação.',
    ],

];
