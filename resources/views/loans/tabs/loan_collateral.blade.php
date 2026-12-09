<div class="tab_content">
    <div class="btn-group-horizontal">
        <a type="button" class="btn bg-gray margin" href="/collateral/add_collateral?loan_id={{$loan->id}}">Add Collateral</a>
    </div>

    <div class="box-footer box-comments">

        @if($collateral->isNotEmpty())
        @forelse($collateral as $c)
        <div class="box-comment">
            <!-- User image -->
            <img src="/images/face_image_placeholder.png" class="img-circle" alt="User Image">
            <div class="comment-text">
                <span class="username">
                    {{$c->collateral->collateral_product_name}}
                </span><!-- /.username -->
                {{$c->collateral->collateral_add_date}}<br>
            </div>
            <!-- /.comment-text -->
        </div>
        @empty
        <p><br><br>No Collateral found.<br><br><br><br></p>
        @endforelse
        @endif
    </div>
</div>