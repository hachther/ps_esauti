{*
* eSauti Event Queue Table
*}
<div class="panel">
    <div class="panel-heading">
        <i class="icon-list"></i> {l s='Recent Events' mod='ps_esauti'}
    </div>
    <div class="panel-body">
        {if $events && count($events) > 0}
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>{l s='Event ID' mod='ps_esauti'}</th>
                        <th>{l s='Type' mod='ps_esauti'}</th>
                        <th>{l s='Status' mod='ps_esauti'}</th>
                        <th>{l s='Attempts' mod='ps_esauti'}</th>
                        <th>{l s='Created' mod='ps_esauti'}</th>
                        <th>{l s='Updated' mod='ps_esauti'}</th>
                        <th>{l s='Error' mod='ps_esauti'}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$events item=event}
                        <tr>
                            <td><small>{$event.event_id|escape:'html':'UTF-8'}</small></td>
                            <td><span class="badge badge-info">{$event.event_type|escape:'html':'UTF-8'}</span></td>
                            <td>
                                {if $event.status == 'delivered'}
                                    <span class="badge badge-success">{$event.status|escape:'html':'UTF-8'}</span>
                                {elseif $event.status == 'failed'}
                                    <span class="badge badge-danger">{$event.status|escape:'html':'UTF-8'}</span>
                                {elseif $event.status == 'processing'}
                                    <span class="badge badge-warning">{$event.status|escape:'html':'UTF-8'}</span>
                                {elseif $event.status == 'dead'}
                                    <span class="badge badge-dark">{$event.status|escape:'html':'UTF-8'}</span>
                                {else}
                                    <span class="badge badge-secondary">{$event.status|escape:'html':'UTF-8'}</span>
                                {/if}
                            </td>
                            <td>{$event.attempts|intval}</td>
                            <td><small>{$event.created_at|escape:'html':'UTF-8'}</small></td>
                            <td><small>{$event.updated_at|escape:'html':'UTF-8'}</small></td>
                            <td>
                                {if $event.last_error}
                                    <small class="text-danger">{$event.last_error|truncate:50:'...'|escape:'html':'UTF-8'}</small>
                                {else}
                                    -
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <div class="alert alert-info">
                {l s='No events in queue.' mod='ps_esauti'}
            </div>
        {/if}
    </div>
</div>

