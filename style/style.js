document.addEventListener("DOMContentLoaded", () => {
  let desc = document.querySelectorAll(".desc");
  let post_opt = document.querySelectorAll(".menu_i");
  let hidden_opt = document.querySelectorAll(".hidden_opt");

  console.log("js is working");

  let fulltext = [];
  let n = 0;

  desc.forEach((element) => {
    let elementId = element.id;
    let s = elementId.replace("s", "");

    if (post_opt[n]) {
      post_opt[n].setAttribute("id", `m${s}`);
      hidden_opt[n].setAttribute("id", `j${s}`);

      let mm = document.getElementById(`m${s}`);
      console.log(`m${s}`);
      console.log(`j${s}`);
      let jj = document.getElementById(`j${s}`);

      mm.addEventListener("click", (e) => {
        e.stopPropagation();
        jj.style.visibility = "visible";
        console.log(jj.style.visibility);
      });
      
      document.addEventListener("click", () => {
        jj.style.visibility = "hidden"; 
        console.log(jj.style.visibility);
      });
    }
    n++;
    
    if (element.textContent.length > 150) {
      fulltext[s] = element.textContent;
      let short = element.textContent.slice(0, 150) + "...";
      element.textContent = short;
    }
  });

  let menu = document.getElementById("show_btn");
  let hidden = document.getElementById("shown_menu");
  let comment_popup = document.getElementById("comments_popup");
  let comment = document.getElementById("close");

  if (menu && hidden) {
    menu.addEventListener("click", (e) => {
      e.stopPropagation();
      hidden.style.visibility = "visible";
      console.log(hidden.style.visibility);
    });

    document.addEventListener("click", () => {
      hidden.style.visibility = "hidden"; 
    });
  }

  if (comment && comment_popup) {
    comment.addEventListener("click", () => {
      comment_popup.style.visibility = "hidden"; 
    });
  }

  let c_content = document.querySelectorAll(".comment");
  console.log(c_content);
  let n_comment = 0;

  c_content.forEach((Comment) => {
    n_comment++;
  });

  let com_label = document.getElementById("com_num");
  if (com_label) {
    com_label.textContent = n_comment;
    com_label.style.fontSize = "12px";
  }

  
  const deleteAccountBtn = document.getElementById('deleteAccountBtn');
  const deleteConfirm = document.getElementById('deleteConfirm');
  const cancelDelete = document.getElementById('cancelDelete');

  if (deleteAccountBtn && deleteConfirm && cancelDelete) {
    deleteAccountBtn.addEventListener('click', function() {
      deleteConfirm.style.display = 'block';
      this.style.display = "none";
      console.log("Delete button clicked");
    });

    cancelDelete.addEventListener('click', function() {
      deleteConfirm.style.display = 'none';
      deleteAccountBtn.style.display = 'inline-flex';
    });
  }
  if(document.title == "home"){
    document.getElementById('home_active').style.color = '#c9a96e';
  }else if(document.title == "academic"){
    document.getElementById('academic_active').style.color = '#c9a96e';
  }else if(document.title == "sport"){
    document.getElementById('sport_active').style.color = '#c9a96e';
  }else if(document.title == "social"){
    document.getElementById('social_active').style.color = '#c9a96e';
  }
});