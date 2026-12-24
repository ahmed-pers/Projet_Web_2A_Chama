/* Translations for the "How to use" page, driven by the shared MyBledi
   language switcher (mb-lang / mb:langchange from assets/js/mb-tools.js). */
(function () {
  'use strict';

  const translations = {
    en: {
      page_title: "FIXMYCITY – How to use",
      title: "How to use FIXMYCITY",
      subtitle: "Five simple steps to report a problem in your city.",
      s1_title: "Add a photo",
      s1_text: "Take a picture of the problem or choose one from your phone.",
      s2_title: "Tell us where",
      s2_text: "Type the address or street, or enter the coordinates.",
      s3_title: "Choose the category",
      s3_text: "Pick the type of problem: road hole, trash, water leak…",
      s4_title: "Add details (optional)",
      s4_text: "Tick the option and write a few words if you want to.",
      s5_title: "Send your report",
      s5_text: "Your report goes to the department in charge of that category.",
      cta: "Start a report"
    },
    fr: {
      page_title: "FIXMYCITY – Mode d'emploi",
      title: "Comment utiliser FIXMYCITY",
      subtitle: "Cinq étapes simples pour signaler un problème dans votre ville.",
      s1_title: "Ajoutez une photo",
      s1_text: "Prenez une photo du problème ou choisissez-en une sur votre téléphone.",
      s2_title: "Indiquez le lieu",
      s2_text: "Saisissez l'adresse ou la rue, ou entrez les coordonnées.",
      s3_title: "Choisissez la catégorie",
      s3_text: "Sélectionnez le type de problème : trou, déchets, fuite d'eau…",
      s4_title: "Ajoutez des détails (facultatif)",
      s4_text: "Cochez l'option et écrivez quelques mots si vous le souhaitez.",
      s5_title: "Envoyez le signalement",
      s5_text: "Votre signalement est transmis au service responsable de cette catégorie.",
      cta: "Commencer un signalement"
    },
    ar: {
      page_title: "FIXMYCITY – كيفية الاستخدام",
      title: "كيف تستخدم FIXMYCITY",
      subtitle: "خمس خطوات بسيطة للإبلاغ عن مشكلة في مدينتك.",
      s1_title: "أضف صورة",
      s1_text: "التقط صورة للمشكلة أو اختر صورة من هاتفك.",
      s2_title: "حدد المكان",
      s2_text: "اكتب العنوان أو اسم الشارع، أو أدخل الإحداثيات.",
      s3_title: "اختر الفئة",
      s3_text: "اختر نوع المشكلة: حفرة في الطريق، قمامة، تسرب مياه…",
      s4_title: "أضف تفاصيل (اختياري)",
      s4_text: "فعّل الخيار واكتب بعض الكلمات إن أردت.",
      s5_title: "أرسل البلاغ",
      s5_text: "يصل بلاغك إلى القسم المسؤول عن هذه الفئة.",
      cta: "ابدأ بلاغًا"
    }
  };

  function setLanguage(lang) {
    const dict = translations[lang] || translations.en;
    document.title = dict.page_title;
    document.querySelectorAll("[data-i18n]").forEach((el) => {
      const key = el.getAttribute("data-i18n");
      if (dict[key]) el.textContent = dict[key];
    });
  }

  function currentLang() {
    try { return localStorage.getItem("mb-lang") || "en"; } catch (e) { return "en"; }
  }

  setLanguage(currentLang());
  document.addEventListener("mb:langchange", (event) => setLanguage(event.detail.lang));
})();
