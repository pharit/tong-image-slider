(function($){
  'use strict';

  function updateHiddenField($list){
    var ids = [];
    $list.children('.tis-image-item').each(function(){
      ids.push($(this).data('id'));
    });
    var target = $list.data('field');
    $(target).val(ids.join(','));
  }

  $(document).on('click', '#tis-add-images', function(e){
    e.preventDefault();
    var $list = $('#tis-image-list');
    var frame = wp.media({
      title: 'Select images',
      multiple: true,
      library: { type: 'image' }
    });
    frame.on('select', function(){
      var selection = frame.state().get('selection');
      selection.each(function(attachment){
        var id = attachment.get('id');
        var url = attachment.get('sizes') && attachment.get('sizes').thumbnail ? attachment.get('sizes').thumbnail.url : attachment.get('url');
        var $item = $('<li class="tis-image-item" data-id="'+id+'">\
          <div class="thumb"><img src="'+url+'" alt="" /></div>\
          <button type="button" class="button-link-delete tis-remove" aria-label="Remove">&times;</button>\
        </li>');
        $list.append($item);
      });
      updateHiddenField($list);
    });
    frame.open();
  });

  $(document).on('click', '.tis-image-item .tis-remove', function(){
    var $list = $('#tis-image-list');
    $(this).closest('.tis-image-item').remove();
    updateHiddenField($list);
  });

  $(function(){
    var $list = $('#tis-image-list');
    if ($list.length){
      $list.sortable({
        items: '> .tis-image-item',
        update: function(){ updateHiddenField($list); }
      });
    }
  });
})(jQuery);


