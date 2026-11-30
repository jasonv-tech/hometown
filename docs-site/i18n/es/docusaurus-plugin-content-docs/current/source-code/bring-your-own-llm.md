---
id: bring-your-own-llm
title: Conecta tu propio modelo
description: "Conecta un modelo tuyo a las interfaces que la edición abierta deja para su asistente."
sidebar_position: 4
---

En myhomet.com un asistente llamado Homie contesta a los clientes, ofrece horarios y agenda visitas por el profesional.
Ese asistente no viene en la edición abierta. De entrada, cada conversación se queda con el profesional.

Puedes conectar un modelo tuyo. La app habla con su asistente solo a través de interfaces en `app/Contracts`; la
edición abierta las une a clases sencillas en `packages/hometown/intelligence-stub`, y tú cambias las que quieras.

## Las interfaces

| Interfaz | Qué hace |
| --- | --- |
| `App\Contracts\Ai\ConversationAssistantContract` | Contesta el mensaje de un cliente en una conversación (textos y el chat del portal) |
| `App\Contracts\Ai\AiTaskContract` | Tareas sueltas por nombre: un saludo, un plan de proyecto, etiquetas de un servicio, leer un recibo o una foto de pendientes, y más (`AiTaskContract::*`) |
| `App\Contracts\Services\LlmClientContract` | Una llamada simple de chat a un modelo, que usan partes más viejas de la app |

El comentario de cada método en `app/Contracts` dice qué entra y qué debe regresar.

## Un asistente de conversación

`handle()` recibe la conversación y el mensaje que contesta. Guarda la respuesta en la conversación como un mensaje
`assistant`: la app se la manda al cliente por texto (si es una conversación de textos) y le avisa al profesional.
Regresa el mismo texto como `next_question`, que es lo que muestra el chat del portal.

```php
<?php

declare(strict_types=1);

namespace App\Ai;

use App\Contracts\Ai\ConversationAssistantContract;
use App\Models\ChatThread;
use Illuminate\Support\Facades\Http;

final class MyAssistant implements ConversationAssistantContract
{
    public function handle(ChatThread $thread, array $input, string $language = 'en'): array
    {
        $history = $thread->messages()->orderBy('id')->get(['role', 'content'])
            ->map(fn ($m): array => ['role' => $m->role === 'assistant' ? 'assistant' : 'user', 'content' => (string) $m->content])
            ->all();

        $text = (string) Http::withToken((string) config('services.my_model.key'))
            ->post('https://your-model.example/v1/chat/completions', [
                'model' => 'your-model',
                'messages' => [
                    ['role' => 'system', 'content' => 'You answer customers of a home-service pro. Never promise a time the pro has not offered.'],
                    ...$history,
                ],
            ])
            ->json('choices.0.message.content', '');

        if ($text !== '') {
            $thread->messages()->create(['role' => 'assistant', 'content' => $text]);
        }

        return ['action' => 'ask', 'next_question' => $text];
    }

    public function guestThreadReadyToBook(ChatThread $thread): void {}

    public function rememberLater(ChatThread $thread): void {}
}
```

## Conectarlo

Únelo en un proveedor de servicios que esté en `bootstrap/providers.php`. Esos cargan después que el del stub, así que
tu unión gana:

```php
public function register(): void
{
    $this->app->bind(\App\Contracts\Ai\ConversationAssistantContract::class, \App\Ai\MyAssistant::class);
}
```

Guarda la llave del modelo en `.env`, nunca en el código.

## Antes de prenderlo

- Un modelo que agenda, cancela o cotiza por un profesional habla por ese profesional. Empieza solo con respuestas y deja
  que el profesional confirme horarios y precios.
- El profesional puede tomar una conversación a mano en cualquier momento; deja fuera al asistente de una conversación
  que lleva el profesional.
- Los textos a clientes siguen las reglas de las compañías telefónicas para mensajes de negocio. Mantén las respuestas
  cortas y nunca mandes enlaces que el cliente no pidió.
