// simple behaviors
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('form.card').forEach(form=>{
    form.addEventListener('submit', function(e){
      const req = form.querySelector('[required]');
      if (req && !req.value.trim()){
        e.preventDefault();
        alert('Please fill required fields.');
        req.focus();
      }
    });
  });
});
