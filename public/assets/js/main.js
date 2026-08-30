/* ======================================================
   ROBMENUISERIE - SCRIPT.JS
====================================================== */

/* ================= HEADER & MENU ================= */

const header = document.getElementById("header");
const menuToggle = document.getElementById("menu-toggle");
const navMenu = document.getElementById("nav-menu");
const navLinks = document.querySelectorAll("#nav-menu a");
const overlay = document.getElementById("menuOverlay");

/* Menu hamburger */
menuToggle.addEventListener("click",()=>{

    navMenu.classList.toggle("active");
    overlay.classList.toggle("active");

    const icon = menuToggle.querySelector("i");

    if(navMenu.classList.contains("active")){

        icon.classList.remove("fa-bars");
        icon.classList.add("fa-xmark");

    }else{

        icon.classList.remove("fa-xmark");
        icon.classList.add("fa-bars");

    }

});

/* Fermer le menu après un clic */
/* Fermer le menu après un clic */
/* Fermer le menu après un clic */
navLinks.forEach(link => {

    link.addEventListener("click", function () {

        // Laisser le navigateur suivre le lien puis fermer le menu
        setTimeout(() => {

            navMenu.classList.remove("active");
            overlay.classList.remove("active");

            const icon = menuToggle.querySelector("i");
            icon.classList.remove("fa-xmark");
            icon.classList.add("fa-bars");

        }, 150);

    });

});

/* Fermer le menu si on repasse en mode PC */
window.addEventListener("resize", () => {

    if (window.innerWidth > 992) {

        navMenu.classList.remove("active");

        const icon = menuToggle.querySelector("i");

        icon.classList.remove("fa-xmark");
        icon.classList.add("fa-bars");

    }

});

overlay.addEventListener("click",()=>{

    navMenu.classList.remove("active");
    overlay.classList.remove("active");

    const icon = menuToggle.querySelector("i");

    icon.classList.remove("fa-xmark");
    icon.classList.add("fa-bars");

});

/* Header au scroll */
window.addEventListener("scroll", () => {

    if (window.scrollY > 50) {
        header.classList.add("active");
    } else {
        header.classList.remove("active");
    }

});


/* ================= MENU ACTIF ================= */

const sections = document.querySelectorAll("section");

window.addEventListener("scroll", () => {

    let current = "";

    sections.forEach(section => {

        const sectionTop = section.offsetTop - 150;
        const sectionHeight = section.offsetHeight;

        if (window.scrollY >= sectionTop &&
            window.scrollY < sectionTop + sectionHeight) {

            current = section.getAttribute("id");

        }

    });

    navLinks.forEach(link => {

        link.classList.remove("active");

        if (link.getAttribute("href") === "#" + current) {
            link.classList.add("active");
        }

    });

});


/* ================= LIGHTBOX ================= */

function openLightbox(btn) {

    const card = btn.closest(".portfolio-card");

    const img = card.querySelector("img").src;
    const category = card.querySelector(".portfolio-content span").innerText;
    const title = card.querySelector(".portfolio-content h3").innerText;
    const desc = card.querySelector(".portfolio-description").innerText;

    document.getElementById("lightbox-img").src = img;
    document.getElementById("lightbox-category").innerText = category;
    document.getElementById("lightbox-title").innerText = title;
    document.getElementById("lightbox-desc").innerText = desc;

    document.getElementById("lightbox").classList.add("active");

}

function closeLightbox() {

    document.getElementById("lightbox").classList.remove("active");

}

/* Fermer en cliquant à côté */
window.addEventListener("click", function (e) {

    const lightbox = document.getElementById("lightbox");

    if (e.target === lightbox) {
        closeLightbox();
    }

});


/* ================= FILTRES ================= */

const filterButtons = document.querySelectorAll(".portfolio-filters button");
const portfolioCards = document.querySelectorAll(".portfolio-card");

filterButtons.forEach(button => {

    button.addEventListener("click", () => {

        filterButtons.forEach(btn => btn.classList.remove("active"));

        button.classList.add("active");

        const filterValue = button.dataset.filter;

        portfolioCards.forEach(card => {

            if (
                filterValue === "all" ||
                card.dataset.category === filterValue
            ) {

                card.style.display = "block";

            } else {

                card.style.display = "none";

            }

        });

    });

});


/* ================= BOUTON RETOUR EN HAUT ================= */

const backToTop = document.getElementById("backToTop");

window.addEventListener("scroll", () => {

    if (window.scrollY > 250) {

        backToTop.style.display = "flex";

    } else {

        backToTop.style.display = "none";

    }

});

backToTop.addEventListener("click", () => {

    window.scrollTo({

        top: 0,
        behavior: "smooth"

    });

});


/* ================= FORMULAIRE DE CONTACT ================= */

const contactForm = document.getElementById("contact-form");

if (contactForm) {

    contactForm.addEventListener("submit", async function (e) {

        e.preventDefault();

        const feedback = document.getElementById("contact-feedback");
        const submitBtn = contactForm.querySelector(".submit-btn");
        const formData = new FormData(contactForm);

        feedback.textContent = "";
        feedback.className = "form-feedback";
        submitBtn.disabled = true;

        try {

            const res = await fetch("/contact", {
                method: "POST",
                headers: { "Accept": "application/json" },
                body: new URLSearchParams(formData),
            });

            const data = await res.json();

            if (!res.ok || !data.ok) {

                const firstError = data.errors ? Object.values(data.errors)[0] : null;
                feedback.textContent = data.error || firstError || "Une erreur est survenue. Merci de réessayer.";
                feedback.classList.add("form-feedback-error");
                submitBtn.disabled = false;
                return;

            }

            feedback.textContent = "Merci ! Votre demande a bien été envoyée. Nous vous répondrons rapidement.";
            feedback.classList.add("form-feedback-success");

            /* Raccourci pratique : ouvrir aussi WhatsApp avec le message pré-rempli. */
            if (data.whatsappNumber) {

                const texte = `Bonjour ${document.querySelector('.logo-text h2')?.innerText || ''} 👋

Nom : ${formData.get("name")}
Numéro : ${formData.get("phone")}
Email : ${formData.get("email")}
Type de projet : ${formData.get("service_type") || ""}

Projet :
${formData.get("message")}`;

                window.open(`https://wa.me/${data.whatsappNumber}?text=${encodeURIComponent(texte)}`, "_blank");

            }

            contactForm.reset();
            submitBtn.disabled = false;

        } catch (err) {

            feedback.textContent = "Impossible d'envoyer votre demande pour le moment. Merci de réessayer.";
            feedback.classList.add("form-feedback-error");
            submitBtn.disabled = false;

        }

    });

}


/* ================= LOADER ================= */

window.addEventListener("load", () => {

    const loader = document.getElementById("loader");

    if (loader) {

        setTimeout(() => {

            loader.classList.add("hide");

        }, 1500);

    }

});