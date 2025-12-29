{*
* eSauti Cron Status Display
*}
<div class="panel">
    <div class="panel-heading">
        <i class="icon-time"></i> {l s='Cron Job Status' mod='ps_esauti'}
    </div>
    <div class="panel-body">
        {if $realtime_enabled}
            <div class="alert alert-info">
                <i class="icon-info-circle"></i>
                <strong>{l s='Real-Time Mode Enabled' mod='ps_esauti'}</strong>
                <p>{$cron_message|escape:'html':'UTF-8'}</p>
            </div>
        {elseif $cron_status == 'working'}
            <div class="alert alert-success">
                <i class="icon-check-circle"></i>
                <strong>{l s='Cron Job Working' mod='ps_esauti'}</strong>
                <p>{$cron_message|escape:'html':'UTF-8'}</p>
            </div>
        {elseif $cron_status == 'warning'}
            <div class="alert alert-warning">
                <i class="icon-warning"></i>
                <strong>{l s='Cron Job Warning' mod='ps_esauti'}</strong>
                <p>{$cron_message|escape:'html':'UTF-8'}</p>
            </div>
        {elseif $cron_status == 'error' || $cron_status == 'not_configured'}
            <div class="alert alert-danger">
                <i class="icon-times-circle"></i>
                <strong>{l s='Cron Job Not Running' mod='ps_esauti'}</strong>
                <p>{$cron_message|escape:'html':'UTF-8'}</p>
            </div>
        {/if}

        {if !$realtime_enabled}
            <div class="form-group">
                <label class="control-label">
                    <strong>{l s='Cron Job Setup' mod='ps_esauti'}</strong>
                </label>
                <p>{l s='Add this command to your server\'s crontab to process events automatically:' mod='ps_esauti'}</p>

                <div class="well" style="background: #f5f5f5; border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
                    <code style="display: block; white-space: pre-wrap; word-break: break-all;">*/5 * * * * curl -s "{$cron_url|escape:'html':'UTF-8'}" > /dev/null 2>&1</code>
                </div>

                <p class="help-block">
                    {l s='Or using wget:' mod='ps_esauti'}
                </p>
                <div class="well" style="background: #f5f5f5; border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
                    <code style="display: block; white-space: pre-wrap; word-break: break-all;">*/5 * * * * wget -q -O - "{$cron_url|escape:'html':'UTF-8'}" > /dev/null 2>&1</code>
                </div>

                <p class="help-block">
                    <i class="icon-info-circle"></i>
                    {l s='This will run the queue processor every 5 minutes. You can adjust the frequency as needed.' mod='ps_esauti'}
                </p>
            </div>

            <div class="form-group">
                <label class="control-label">
                    <strong>{l s='Your Cron Token' mod='ps_esauti'}</strong>
                </label>
                <div class="well" style="background: #fffbe6; border: 1px solid #ffd700; padding: 10px;">
                    <code style="font-size: 14px; color: #000;">{$cron_token|escape:'html':'UTF-8'}</code>
                </div>
                <p class="help-block">
                    <i class="icon-lock"></i>
                    {l s='Keep this token secure. It authenticates your cron requests.' mod='ps_esauti'}
                </p>
            </div>

            {if $last_run}
                <div class="form-group">
                    <label class="control-label">
                        <strong>{l s='Last Successful Run' mod='ps_esauti'}</strong>
                    </label>
                    <p>{$last_run|escape:'html':'UTF-8'}</p>
                </div>
            {/if}
        {/if}

        <div class="alert alert-info" style="margin-top: 15px;">
            <i class="icon-lightbulb-o"></i>
            <strong>{l s='Alternative: Real-Time Sending' mod='ps_esauti'}</strong>
            <p>
                {l s='You can enable "Real-Time Event Sending" in the Queue & Reliability section below if you prefer events to be sent immediately instead of using a cron job. This is recommended only for low-traffic stores.' mod='ps_esauti'}
            </p>
        </div>
    </div>
</div>

