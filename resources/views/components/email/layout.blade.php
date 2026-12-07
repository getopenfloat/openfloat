@props(['title', 'preview', 'mailMessage' => null, 'actionLabel' => null, 'actionUrl' => null])

@php
    // Hex equivalents of the light-theme tokens in resources/css/app.css.
    $colors = [
        'card' => '#ffffff',
        'background' => '#f5f7fa',
        'border' => '#d4d8dc',
        'foreground' => '#101725',
        'foreground-muted' => '#505561',
        'primary' => '#30b631',
        'primary-active' => '#1e9320',
    ];

    $styles = [
        'body' => "margin:0; color:{$colors['foreground']}; font-family:Arial,sans-serif;",
        'preview' => 'display:none; max-height:0; overflow:hidden; mso-hide:all;',
        'container' => 'max-width:560px; border-collapse:separate; border-spacing:0;',
        'card' => "background-color:{$colors['background']}; padding:32px 28px; border:1px solid {$colors['border']}; border-radius:16px; font-size:16px; line-height:1.6;",
        'logoWrapper' => 'margin:0 0 32px; text-align:center;',
        'logo' => 'width:156px; max-width:100%; height:auto; border:0; vertical-align:middle;',
        'greeting' => 'margin:0 0 12px;',
        'text' => 'margin:0 0 24px;',
        'buttonFrame' => "background-color:{$colors['primary']}; border-radius:8px; text-align:center;",
        'button' => "display:inline-block; padding:13px 28px; color:{$colors['background']}; font-weight:bold; text-decoration:none;",
        'footer' => "margin:24px 0 0; padding-top:16px; border-top:1px solid {$colors['border']}; color:{$colors['foreground-muted']}; font-size:14px;",
    ];

    $logo = 'images/logo-full.png';
    $logoSrc = isset($mailMessage) ? $mailMessage->embed(public_path($logo)) : asset($logo);
@endphp

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>

<body style="{{ $styles['body'] }}">
    <div style="{{ $styles['preview'] }}" aria-hidden="true">{{ $preview }}</div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                    style="{{ $styles['container'] }}">
                    <tr>
                        <td style="{{ $styles['card'] }}">
                            <p style="{{ $styles['logoWrapper'] }}">
                                <img src="{{ $logoSrc }}" width="156" alt="OpenFloat"
                                    style="{{ $styles['logo'] }}">
                            </p>

                            @isset($greeting)
                                <p style="{{ $styles['greeting'] }}">{{ $greeting }}</p>
                            @endisset

                            <div style="{{ $styles['text'] }}">{{ $slot }}</div>

                            @isset($actionLabel)
                                <table role="presentation" align="center" cellspacing="0" cellpadding="0">
                                    <tr>
                                        <td style="{{ $styles['buttonFrame'] }}">
                                            <a @isset($actionUrl) href="{{ $actionUrl }}" @endisset
                                                style="{{ $styles['button'] }}">
                                                {{ $actionLabel }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endisset

                            @isset($note)
                                <p style="{{ $styles['footer'] }}">{{ $note }}</p>
                            @endisset
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
