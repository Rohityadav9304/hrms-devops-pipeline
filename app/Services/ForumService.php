<?php

namespace App\Services;

use App\Models\Forum;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ForumService
{
    /**
     * Create a new forum.
     *
     * @throws ValidationException
     */
    public function create(array $data): Forum
    {
        $title = $data['title'] ?? null;

        if (empty($title)) {
            throw ValidationException::withMessages(['title' => 'The title field is required.']);
        }

        if (strlen($title) > 150) {
            throw ValidationException::withMessages(['title' => 'The title may not be greater than 150 characters.']);
        }

        return Forum::create([
            'title'       => $title,
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Update an existing forum.
     *
     * @throws ValidationException
     */
    public function update(int $id, array $data): Forum
    {
        $forum = Forum::findOrFail($id);

        if (isset($data['title'])) {
            if (empty($data['title'])) {
                throw ValidationException::withMessages(['title' => 'The title field is required.']);
            }
            if (strlen($data['title']) > 150) {
                throw ValidationException::withMessages(['title' => 'The title may not be greater than 150 characters.']);
            }
        }

        $forum->update([
            'title'       => $data['title'] ?? $forum->title,
            'description' => array_key_exists('description', $data) ? $data['description'] : $forum->description,
        ]);

        return $forum->fresh();
    }

    /**
     * Delete a forum by ID.
     */
    public function delete(int $id): bool
    {
        Forum::findOrFail($id)->delete();
        return true;
    }

    /**
     * List all forums with post counts.
     */
    public function list(): Collection
    {
        return Forum::withCount('posts')->get();
    }
}
