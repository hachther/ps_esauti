{*
* eSauti Queue Statistics
*}
<div class="panel">
    <div class="panel-heading">
        <i class="icon-bar-chart"></i> {l s='Queue Statistics' mod='ps_esauti'}
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-md-2">
                <div class="alert alert-info text-center">
                    <h4>{$stats.pending|intval}</h4>
                    <p>{l s='Pending' mod='ps_esauti'}</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="alert alert-warning text-center">
                    <h4>{$stats.processing|intval}</h4>
                    <p>{l s='Processing' mod='ps_esauti'}</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="alert alert-success text-center">
                    <h4>{$stats.delivered|intval}</h4>
                    <p>{l s='Delivered' mod='ps_esauti'}</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="alert alert-danger text-center">
                    <h4>{$stats.failed|intval}</h4>
                    <p>{l s='Failed' mod='ps_esauti'}</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="alert alert-dark text-center">
                    <h4>{$stats.dead|intval}</h4>
                    <p>{l s='Dead' mod='ps_esauti'}</p>
                </div>
            </div>
        </div>
    </div>
</div>

