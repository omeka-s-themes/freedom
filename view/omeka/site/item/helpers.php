<?php

// 20260910: Convert the ISO-style dates used in RLDP metadata into the
// human-readable format used on item display pages.
//
// YYYY-MM becomes "September, 2026"
// YYYY-MM-DD becomes "September 10, 2026"
// Anything else is returned unchanged.

function rldp_format_display_date($date)
    {
    $date = trim((string) $date);

    if (strlen($date) == 7)
        {
        $display_date = date_create($date);
        $display_date = date_format($display_date, 'F, Y');
        }
    elseif (strlen($date) == 10)
        {
        $display_date = date_create($date);
        $display_date = date_format($display_date, 'F j, Y');
        }
    else
        {
        $display_date = $date;
        }

    return $display_date;
    }

// 20260912: Display a labeled metadata row containing links to
// Omeka resources. The separator controls how multiple values display.

function rldp_display_linked_resource_row($values, $label, $separator = ' ')
    {
    $links = [];

    if (!empty($values))
        {
        foreach ($values as $value)
            {
            $resource_item = $value->valueResource();

            if ($resource_item)
                {
                $links[] =
                    '<a href="' . $resource_item->url() . '">' .
                    $resource_item->displayTitle() .
                    '</a>';
                }
            }
        }

    if (!empty($links))
        {
        echo '<div class="text-metadata-row">';
        echo '<span class="text-metadata-label">' . $label . '</span> ';
        echo implode($separator, $links);
        echo '</div>';
        }
    }

// not currently in use (not much savings in code) but keeping for now
// 20260911: Extract Omeka item IDs from @reverse relationship entries.

function rldp_get_reverse_item_ids($reverse_items)
    {
    $item_ids = [];

    if (!empty($reverse_items) && is_array($reverse_items))
        {
        foreach ($reverse_items as $reverse_item)
            {
            if (isset($reverse_item['@id']))
                {
                $item_ids[] = preg_replace(
                    '/.*\//',
                    '',
                    (string) $reverse_item['@id']
                    );
                }
            }
        }

    return $item_ids;
    }

?>