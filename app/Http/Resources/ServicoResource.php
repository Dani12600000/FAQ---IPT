<?php

namespace App\Http\Resources;

use App\Models\Servico;
use App\Support\Idioma;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Servico
 */
#[SchemaName('Servico')]
class ServicoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'nome' => $this->traduzir('nome'),
            'descricao' => $this->traduzir('descricao'),
            'ordem' => $this->ordem,
            'url' => route('faq.servico', [$this->slug, ...Idioma::parametros()]),
            // Contactos opcionais do serviço (null quando não estão preenchidos).
            'contactos' => [
                'email' => $this->email,
                'telefone' => $this->telefone,
                'horario' => $this->traduzir('horario'),
                'pagina_url' => $this->pagina_url,
            ],
            'categorias' => CategoriaResource::collection($this->whenLoaded('categorias')),
        ];
    }
}
