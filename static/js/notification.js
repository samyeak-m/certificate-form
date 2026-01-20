(function() {
    let notificationElement = null;
    let notificationTimer = null;
    let notificationStartTime = null;
    let notificationRemainingTime = null;
    let notificationDuration = 5000;
    let isPaused = false;

    function createNotificationElement() {
        const element = document.createElement('div');
        element.id = 'custom-notification';
        element.innerHTML = `
            <div class="icon"></div>
            <div class="message"></div>
            <div class="progress-bar">
                <div class="progress-bar-inner"></div>
            </div>
        `;
        

        element.addEventListener('mouseenter', pauseNotification);
        element.addEventListener('mouseleave', resumeNotification);
        
        document.body.appendChild(element);
        return element;
    }

    function pauseNotification() {
        if (!notificationElement || !notificationElement.classList.contains('show') || isPaused) {
            return;
        }

        isPaused = true;
        

        if (notificationTimer) {
            clearTimeout(notificationTimer);
            notificationTimer = null;
        }


        const elapsed = Date.now() - notificationStartTime;
        notificationRemainingTime = Math.max(0, notificationDuration - elapsed);


        const progressBar = notificationElement.querySelector('.progress-bar-inner');
        if (progressBar) {
            const computedStyle = window.getComputedStyle(progressBar);
            const currentTransform = computedStyle.transform;
            progressBar.style.transition = 'none';
            progressBar.style.transform = currentTransform;
        }
    }

    function resumeNotification() {
        if (!notificationElement || !notificationElement.classList.contains('show') || !isPaused) {
            return;
        }

        isPaused = false;
        notificationStartTime = Date.now();


        const progressBar = notificationElement.querySelector('.progress-bar-inner');
        if (progressBar && notificationRemainingTime > 0) {

            const currentProgress = 1 - (notificationRemainingTime / notificationDuration);
            

            progressBar.style.transition = `transform ${notificationRemainingTime}ms linear`;
            progressBar.style.transform = 'scaleX(1)';
        }


        if (notificationRemainingTime > 0) {
            notificationTimer = setTimeout(() => {
                hideNotification();
            }, notificationRemainingTime);
        }
    }

    function hideNotification() {
        if (notificationElement) {
            notificationElement.classList.remove('show');
            isPaused = false;
            notificationTimer = null;
            notificationRemainingTime = null;
        }
    }

    window.showNotification = function({ type = 'info', message = '', duration = 5000 }) {
        if (!notificationElement) {
            notificationElement = createNotificationElement();
        }


        if (notificationTimer) {
            clearTimeout(notificationTimer);
        }


        isPaused = false;
        notificationDuration = duration;
        notificationStartTime = Date.now();
        notificationRemainingTime = duration;


        notificationElement.className = type;
        notificationElement.querySelector('.message').textContent = message;
        
        const iconMap = {
            success: '✅',
            error: '❌',
            info: 'ⓘ',
            warning: '⚠️'
        };
        notificationElement.querySelector('.icon').textContent = iconMap[type] || 'ℹ';


        const progressBar = notificationElement.querySelector('.progress-bar-inner');
        progressBar.style.transition = 'none';
        progressBar.style.transform = 'scaleX(0)';


        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                notificationElement.classList.add('show');
                

                setTimeout(() => {
                    progressBar.style.transition = `transform ${duration}ms linear`;
                    progressBar.style.transform = 'scaleX(1)';
                }, 50);
            });
        });


        notificationTimer = setTimeout(() => {
            hideNotification();
        }, duration);
    };


    window.closeNotification = function() {
        hideNotification();
    };
})();