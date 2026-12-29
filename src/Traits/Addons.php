<?php

namespace Maicol07\SSO\Traits;

use Hooks\Hooks;
use InvalidArgumentException;

trait Addons
{
    private Hooks $hooks;

    /** @var array List of loaded addons */
    private array $addons = [];

    /**
     * Load an addon to the plugin
     *
     * @param  string  $addon  Class name to add as addon
     */
    public function loadAddon(string $addon): int
    {
        $this->addons[] = new $addon($this->hooks, $this);

        return array_key_last($this->addons);
    }

    /**
     * Unloads an addon from the plugin
     *
     * @param  string  $addon  Addon class name to remove
     *
     * @throws InvalidArgumentException If the addon is not loaded
     */
    public function unloadAddon(string $addon): self
    {
        $key = $this->getAddonKey($addon);
        $this->addons[$key]->unload();
        unset($this->addons[$key]);

        return $this;
    }

    /**
     * Set addon properties
     *
     * @throws InvalidArgumentException If the addon is not loaded
     */
    public function setAddonProperties(string $addon, array $attributes): self
    {
        $hook = $this->addons[$this->getAddonKey($addon)];
        foreach ($attributes as $key => $value) {
            $hook->{$key} = $value;
        }

        return $this;
    }

    /**
     * Check if addon is loaded
     */
    public function isAddonLoaded(string $addon): bool
    {
        return in_array($addon, array_map('get_class', $this->addons), true);
    }

    /**
     * A simple proxy to Hook do_action function
     */
    public function action_hook(string $tag): ?int
    {
        $args = func_get_args();
        array_shift($args);

        if (! $this->hooks->has_action($tag)) {
            return -1;
        }

        $this->hooks->do_action($tag, $args);

        return null;
    }

    /**
     * A simple proxy to Hook apply_filters function
     *
     *
     * @return mixed
     *
     * @noinspection MissingReturnTypeInspection
     * @noinspection MissingParameterTypeDeclarationInspection
     */
    public function filter_hook(string $tag, $value)
    {
        if (! $this->hooks->has_filter($tag)) {
            return -1;
        }

        return $this->hooks->apply_filters($tag, $value);
    }

    private function getAddonKey(string $addon): int
    {
        $key = array_search($addon, array_map('get_class', $this->addons), true);
        if ($key === false) {
            throw new InvalidArgumentException("Addon not loaded: $addon");
        }

        return $key;
    }

    /**
     * Inits the addons hooks
     */
    private function initAddons(): void
    {
        $this->hooks = new Hooks;
    }
}
