<header class="header">
        <div class="container header-container">
            <div class="logo">
                <img src="https://www.mubas.ac.mw/images/mubas-logo-full.png" alt="">
                <div class="logo-text">MUBAS<span>Blog</span></div>
            </div>
            <nav>
                <ul>
                    <li><a href="home.php" id='home_active'>Home</a></li>
                    <li><a href="academic.php" id='academic_active'>Academic</a></li>
                    <li><a href="sport.php" id='sport_active'>Sports</a></li>
                    <li><a href="social.php" id='social_active'>Social</a></li>
                    <li><a href="createpost.php" class="create-post-btn"><i class="fa-solid fa-plus"></i></a></li>
                </ul>
            </nav>
            <div class="user-menu-wrapper">
                <div class="user-profile">
                    <div class="user-avatar">
                        <?php
                            if($_SESSION['img'] !== ""){
                                echo '<img src="'.$_SESSION['img'].'" alt="" class="user_img">';
                            }else{
                                echo '<i class="fas fa-user"></i>';
                            }
                        ?>
                        
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
                        <div class="user-role"><?=$_SESSION['role']?></div>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="user-dropdown">
                    <a href="profile_view.php"><div class="dropdown-header">
                        <?php
                            if($_SESSION['img'] !== ""){
                                echo '<img src="'.$_SESSION['img'].'" alt="" class="user_img">';
                            }else{
                                echo '<i class="fas fa-user-circle dropdown-avatar"></i>';
                            }
                        ?>
                        
                        <div class="dropdown-user-info">
                            <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                            <span>@<?= strtolower(str_replace(' ', '', $_SESSION['name'])) ?></span>
                        </div>
                    </div></a>
                    
                    <a href="logout.php" class="dropdown-item logout"><i class="fas fa-sign-out-alt"></i> Log Out</a>
                </div>
            </div>
            <div class="menu-dropdown" id="shown_menu">
                <a href="#" class="dropdown-menu-item"><i class="fas fa-home"></i> Home</a>
                <a href="academic.php" class="dropdown-menu-item"><i class="fas fa-graduation-cap"></i> Academic</a>
                <a href="sport.php" class="dropdown-menu-item"><i class="fas fa-football"></i> Sport</a>
                <a href="social.php" class="dropdown-menu-item"><i class="fas fa-user-group"></i> Social</a>
                <a href="createpost.php" class="dropdown-menu-item"><i class="fa-solid fa-plus"></i> Create Post</a>
            </div>
            <button class="mobile-menu-btn" id="show_btn">      
                <i class="fas fa-bars"></i>
            </button>
        </div>  
    </header>