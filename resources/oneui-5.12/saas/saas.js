/*
 * CGBOD super-admin: OneUI 5.12 core (Bootstrap 5.3.8 + SimpleBar).
 * Build: tools/build-saas-oneui.sh  ->  public/js/saas-oneui.app.js
 * Dark mode stays off: the super-admin keeps its light blue theme.
 */
import Template from "../js/oneui/modules/template.js";

class App extends Template {}

window.One = new App({ darkMode: "off" });
