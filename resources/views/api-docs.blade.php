<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>StreamZone API Docs</title>
        <link rel="stylesheet" href="/swagger-ui/swagger-ui.css">
        <link rel="icon" type="image/png" href="/swagger-ui/favicon-32x32.png">
        <style>
            body {
                margin: 0;
                background: #f8fafc;
            }
            .topbar {
                display: none;
            }
        </style>
    </head>
    <body>
        <div id="swagger-ui"></div>

        <script src="/swagger-ui/swagger-ui-bundle.js"></script>
        <script>
            window.addEventListener('load', function () {
                window.ui = SwaggerUIBundle({
                    url: '/api-docs/openapi.yaml',
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    docExpansion: 'list',
                    defaultModelsExpandDepth: 1,
                    tryItOutEnabled: true,
                    persistAuthorization: true,
                    presets: [SwaggerUIBundle.presets.apis],
                });
            });
        </script>
    </body>
</html>
