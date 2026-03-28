<?php require_once 'header.php'; ?>

<section class="hero-section text-center bg-animated-gradient">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 animate-fade-in-up">
                <div class="badge bg-primary-custom text-white rounded-pill px-3 py-2 mb-3 shadow-sm">
                    <i class="bi bi-star-fill text-warning me-1"></i> The best way to manage your work
                </div>
                <h1 class="display-3 fw-bold mb-4 text-dark delay-1 animate-fade-in-up">Organize your work with <span class="text-primary-custom">Taskify</span></h1>
                <p class="lead text-muted mb-5 fs-4 delay-2 animate-fade-in-up">Taskify helps users track their study progress and manage tasks and projects efficiently with deadlines and detailed tracking.</p>
                <div class="d-flex justify-content-center gap-3 delay-3 animate-scale-in">
                    <a href="register.php" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow">
                        Get Started <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <a href="features.php" class="btn btn-outline-secondary btn-lg px-5 py-3 rounded-pill fw-bold bg-white">
                        Learn More
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container py-5">
        <div class="row g-4 text-center">
            <div class="col-md-4 animate-fade-in-up delay-1">
                <div class="card h-100 hover-elevate border-0 shadow-sm p-4">
                    <div class="card-body">
                        <div class="feature-icon mx-auto mb-4">
                            <i class="bi bi-list-task"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Task Management</h4>
                        <p class="text-muted">Create, organize, and track your tasks with ease. Never miss a deadline again.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 animate-fade-in-up delay-2">
                <div class="card h-100 hover-elevate border-0 shadow-sm p-4">
                    <div class="card-body">
                        <div class="feature-icon mx-auto mb-4">
                            <i class="bi bi-folder-check"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Project Tracking</h4>
                        <p class="text-muted">Group your tasks into projects for better organization and workflow management.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 animate-fade-in-up delay-3">
                <div class="card h-100 hover-elevate border-0 shadow-sm p-4">
                    <div class="card-body">
                        <div class="feature-icon mx-auto mb-4">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Study Progress</h4>
                        <p class="text-muted">Monitor your productivity and study progress with our intuitive dashboard.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
