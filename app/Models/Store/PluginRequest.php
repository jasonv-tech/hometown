<?php

declare(strict_types=1);

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Model;

/**
 * An app or plugin someone asked for from /requests. Pending until the team approves it from the link in its email;
 * approved ones join the curated list on the page.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $text
 * @property string $kind
 * @property string $side
 * @property string|null $category
 * @property string $requester_name
 * @property string $requester_email
 * @property string $status
 */
class PluginRequest extends Model
{
    public const string PENDING = 'pending';

    public const string APPROVED = 'approved';

    public const string REJECTED = 'rejected';

    protected $fillable = ['slug', 'name', 'text', 'kind', 'side', 'category', 'requester_name', 'requester_email', 'status'];

    /**
     * The shape the page reads for every request, curated or sent in.
     *
     * @return array<string, mixed>
     */
    public function toDirectoryRow(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'text' => $this->text,
            'kind' => $this->kind,
            'type' => $this->kind === 'app' ? 'App' : 'Plugin',
            'side' => $this->side,
            'cats' => [$this->category ?? 'Requested by the community'],
            'state' => 'open',
        ];
    }
}
