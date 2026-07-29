<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Framework Authentication Messages
    |--------------------------------------------------------------------------
    */

    'failed' => 'Estas credenciais não correspondem aos nossos registos.',
    'password' => 'A palavra-passe indicada está incorreta.',
    'throttle' => 'Demasiadas tentativas de entrada. Tente novamente dentro de :seconds segundos.',

    /*
    |--------------------------------------------------------------------------
    | Authentication Screens
    |--------------------------------------------------------------------------
    */

    'fields' => [
        'name' => 'Nome',
        'email' => 'Endereço de email',
        'password' => 'Palavra-passe',
        'password_confirmation' => 'Confirmar palavra-passe',
        'current_password' => 'Palavra-passe atual',
        'new_password' => 'Nova palavra-passe',
        'remember_me' => 'Manter a sessão iniciada neste dispositivo',
    ],

    'login' => [
        'title' => 'Entrar',
        'heading' => 'Bem-vindo de volta',
        'subheading' => 'Entre para gerir as suas votações e votar.',
        'submit' => 'Entrar',
        'forgot_password' => 'Esqueceu-se da palavra-passe?',
        'no_account' => 'Ainda não tem conta?',
        'register_link' => 'Criar uma',
    ],

    'register' => [
        'title' => 'Criar conta',
        'heading' => 'Crie a sua conta',
        'subheading' => 'O registo está aberto a todos. Receberá um email para confirmar o seu endereço.',
        'submit' => 'Criar conta',
        'has_account' => 'Já está registado?',
        'login_link' => 'Entrar',
    ],

    'logout' => [
        'done' => 'A sua sessão foi terminada.',
    ],

    'forgot_password' => [
        'title' => 'Recuperar palavra-passe',
        'heading' => 'Esqueceu-se da palavra-passe?',
        'subheading' => 'Indique o seu endereço de email e enviaremos uma ligação para escolher uma nova palavra-passe.',
        'submit' => 'Enviar ligação de recuperação',
        'back_to_login' => 'Voltar a entrar',
    ],

    'reset_password' => [
        'title' => 'Escolher uma nova palavra-passe',
        'heading' => 'Escolha uma nova palavra-passe',
        'subheading' => 'Escolha algo que não use noutro sítio.',
        'submit' => 'Guardar nova palavra-passe',
    ],

    'verify_email' => [
        'title' => 'Confirmar o email',
        'heading' => 'Confirme o seu endereço de email',
        'subheading' => 'Enviámos uma ligação de confirmação para :email. Abra-a para terminar a configuração da conta.',
        'resend' => 'Enviar a ligação novamente',
        'sent' => 'Vai a caminho uma nova ligação de confirmação.',
        'verified' => 'O seu endereço de email está confirmado. Bem-vindo à :app.',
        'already_verified' => 'O seu endereço de email já estava confirmado.',
        'banner' => 'Confirme o seu endereço de email para criar votações e votar.',
        'banner_action' => 'Reenviar a ligação',
        'required' => 'Confirme primeiro o seu endereço de email.',
    ],

    'profile' => [
        'title' => 'Conta',
        'heading' => 'A sua conta',
        'details_title' => 'Perfil',
        'details_subtitle' => 'O seu nome aparece junto às opções que submeter e, quando uma votação não é anónima, junto ao seu boletim de voto.',
        'details_saved' => 'Perfil atualizado.',
        'email_changed_notice' => 'Alterar o endereço de email obriga a confirmar o novo antes de poder criar votações ou votar novamente.',
        'preferences_title' => 'Idioma e tema',
        'preferences_subtitle' => 'Acompanham-no em todos os dispositivos onde iniciar sessão.',
        'preferences_saved' => 'Preferências atualizadas.',
        'password_title' => 'Palavra-passe',
        'password_subtitle' => 'Confirme a palavra-passe atual para escolher uma nova.',
        'password_saved' => 'Palavra-passe atualizada.',
    ],

];
