<?php

declare(strict_types=1);

/*
| O menu de conta e as definições de conta
|--------------------------------------------------------------------------
| Tudo o que aparece no menu de perfil e na página de conta. O texto de início
| de sessão, registo e palavra-passe permanece em auth.php; este ficheiro trata
| da gestão da própria conta por quem já a tem.
*/

return [

    'menu' => [
        'label' => 'Menu da conta',
        'profile' => 'O meu perfil',
        'rewards' => 'Pontos e recompensas',
        'settings' => 'Definições',
        'theme' => 'Aspeto',
        'language' => 'Idioma',
        'selected' => 'Selecionado',
        'sign_out' => 'Terminar sessão',
    ],

    'preferences' => [
        'heading' => 'Preferências',
        'subheading' => 'Idioma, aspeto e como as suas votações são apresentadas. Aplicam-se em todos os dispositivos onde tenha sessão iniciada.',
        'saved' => 'Preferências guardadas.',
    ],

    'privacy' => [
        'heading' => 'Privacidade',
        'subheading' => 'O que as outras pessoas podem ver sobre você.',
        'show_in_rankings' => 'Mostrar-me na tabela pública de classificações',
        'show_in_rankings_help' => 'O seu nome e total de pontos aparecem na página pública de classificações. O seu endereço de email nunca é mostrado. Se desativar, fica oculto para todos os outros; mantém os seus pontos e continua a ver a sua própria posição.',
        'saved' => 'Definições de privacidade guardadas.',
    ],

    'view' => [
        'label' => 'Apresentação predefinida das votações',
        'help' => 'Se as listas de votações abrem como cartões ou como lista compacta. Pode sempre alternar em qualquer página.',
    ],

];
