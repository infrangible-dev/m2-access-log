<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Traits;

/**
 * The settings of the pages of the access log.
 */
trait Entry
{
    /**
     * Returns the key of the module.
     *
     * @return string
     */
    protected function getModuleKey(): string
    {
        return 'Infrangible_AccessLog';
    }

    /**
     * Returns the key of the ACL resource.
     *
     * @return string
     */
    protected function getResourceKey(): string
    {
        return 'access_log';
    }

    /**
     * Returns the key of the menu entry.
     *
     * @return string
     */
    protected function getMenuKey(): string
    {
        return 'access_log';
    }

    /**
     * Returns the title of the page.
     *
     * @return string
     */
    protected function getTitle(): string
    {
        return __('Access Log')->render();
    }

    /**
     * Returns the name of the model.
     *
     * @return string
     */
    protected function getObjectName(): string
    {
        return 'Entry';
    }

    /**
     * Returns the name of the request parameter with the ID of an entry.
     *
     * @return string|null
     */
    protected function getObjectField(): ?string
    {
        return 'entry_id';
    }

    /**
     * Entries are written by the module only.
     *
     * @return bool
     */
    protected function allowAdd(): bool
    {
        return false;
    }

    /**
     * Entries cannot be changed.
     *
     * @return bool
     */
    protected function allowEdit(): bool
    {
        return false;
    }

    /**
     * The list shows all values of the entries.
     *
     * @return bool
     */
    protected function allowView(): bool
    {
        return false;
    }

    /**
     * Entries cannot be deleted.
     *
     * @return bool
     */
    protected function allowDelete(): bool
    {
        return false;
    }

    /**
     * Entries cannot be deleted.
     *
     * @return bool
     */
    protected function allowMassDelete(): bool
    {
        return false;
    }

    /**
     * Entries can be exported.
     *
     * @return bool
     */
    protected function allowExport(): bool
    {
        return true;
    }

    /**
     * Returns the message for an entry that does not exist.
     *
     * @return string
     */
    protected function getObjectNotFoundMessage(): string
    {
        return __('The entry does not exist anymore.')->render();
    }
}
