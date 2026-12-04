import os
import sys
import socket
import webbrowser
import subprocess
import tkinter as tk
from tkinter import messagebox

class GestorEleccionesApp:
    def __init__(self, root):
        self.root = root
        self.root.title("Elecciones Escolares")
        self.root.geometry("420x420")
        self.root.resizable(False, False)
        
        self.php_process = None
        self.mostrar_cmd_var = tk.BooleanVar(value=False)
        self.modo_oscuro_var = tk.BooleanVar(value=True)  # Modo Oscuro por defecto
        self.puerto = "8000"
        
        if getattr(sys, 'frozen', False):
            self.base_dir = os.path.dirname(sys.executable)
        else:
            self.base_dir = os.path.dirname(os.path.abspath(__file__))

        # --- CARGAR ÍCONO DE LA VENTANA (.ico) ---
        ruta_icono = os.path.join(self.base_dir, "icono.ico")
        if os.path.exists(ruta_icono):
            try:
                self.root.iconbitmap(ruta_icono)
            except Exception:
                pass

        self.php_exe = self.escanear_php()
        if not self.php_exe:
            messagebox.showerror("Error", "No se encontró 'php.exe' en la raíz.")
            sys.exit(1)

        self.ip_local = self.obtener_ip_local()
        self.create_widgets()
        self.aplicar_tema()
        
        self.root.protocol("WM_DELETE_WINDOW", self.al_cerrar)

    def escanear_php(self):
        for root, dirs, files in os.walk(self.base_dir):
            if "php.exe" in files:
                return os.path.join(root, "php.exe")
        return None

    def obtener_ip_local(self):
        try:
            s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
            s.connect(("8.8.8.8", 80))
            ip = s.getsockname()[0]
            s.close()
            return ip
        except Exception:
            return "127.0.0.1"

    def aplicar_tema(self):
        es_oscuro = self.modo_oscuro_var.get()
        
        # Paletas de color
        bg_main = "#0f172a" if es_oscuro else "#f1f5f9"
        card_bg = "#1e293b" if es_oscuro else "#ffffff"
        fg_main = "#f8fafc" if es_oscuro else "#0f172a"
        border_col = "#334155" if es_oscuro else "#cbd5e1"
        
        self.root.configure(bg=bg_main)
        self.main_frame.configure(bg=bg_main)

        for tarjeta in [self.net_frame, self.srv_frame, self.nav_frame]:
            tarjeta.configure(bg=card_bg, highlightbackground=border_col, highlightthickness=1)

        for sub in [self.srv_top, self.opts_frame, self.btn_srv_grid]:
            sub.configure(bg=card_bg)

        for lbl in self.labels_texto:
            lbl.configure(bg=card_bg, fg=fg_main)

        for chk in [self.chk_cmd, self.chk_theme]:
            chk.configure(
                bg=card_bg, fg=fg_main, 
                selectcolor=card_bg, 
                activebackground=card_bg, 
                activeforeground=fg_main
            )

        self.lbl_ip.configure(bg=card_bg, fg="#38bdf8" if es_oscuro else "#0284c7", activebackground=card_bg)
        self.actualizar_estado_ui(card_bg)

        # Configuración fija de botones de navegación (compatibles con ambos modos)
        self.btn_index.configure(
            bg="#2563eb", fg="#ffffff", activebackground="#1d4ed8", activeforeground="#ffffff"
        )
        self.btn_panel.configure(
            bg="#0284c7", fg="#ffffff", activebackground="#0369a1", activeforeground="#ffffff"
        )
        self.btn_resultados.configure(
            bg="#d97706", fg="#ffffff", activebackground="#b45309", activeforeground="#ffffff"
        )

    def actualizar_estado_ui(self, card_bg):
        if self.php_process and self.php_process.poll() is None:
            self.lbl_estado.config(text="EN MARCHA 🟢", fg="#22c55e", bg=card_bg)
        else:
            self.lbl_estado.config(text="DETENIDO 🔴", fg="#ef4444", bg=card_bg)

    def create_widgets(self):
        self.main_frame = tk.Frame(self.root)
        self.main_frame.pack(fill=tk.BOTH, expand=True, padx=12, pady=12)

        self.labels_texto = []

        # 1. Enlace Wi-Fi
        self.net_frame = tk.Frame(self.main_frame, padx=12, pady=10)
        self.net_frame.pack(fill=tk.X, pady=(0, 8))

        lbl_net = tk.Label(self.net_frame, text="🌐 Enlace Wi-Fi", font=("Segoe UI", 9, "bold"))
        lbl_net.pack(anchor=tk.W)
        self.labels_texto.append(lbl_net)

        self.url_text = f"http://{self.ip_local}:{self.puerto}/www/index.php"
        self.lbl_ip = tk.Button(
            self.net_frame, text=self.url_text, font=("Consolas", 10, "bold"),
            relief=tk.FLAT, cursor="hand2", command=lambda: self.abrir_url("www/index.php")
        )
        self.lbl_ip.pack(fill=tk.X, pady=(4, 0))

        # 2. Control Servidor PHP
        self.srv_frame = tk.Frame(self.main_frame, padx=12, pady=10)
        self.srv_frame.pack(fill=tk.X, pady=(0, 8))

        self.srv_top = tk.Frame(self.srv_frame)
        self.srv_top.pack(fill=tk.X, pady=(0, 6))

        lbl_srv = tk.Label(self.srv_top, text="⚡ Servidor", font=("Segoe UI", 9, "bold"))
        lbl_srv.pack(side=tk.LEFT)
        self.labels_texto.append(lbl_srv)

        self.lbl_estado = tk.Label(self.srv_top, text="DETENIDO 🔴", font=("Segoe UI", 9, "bold"))
        self.lbl_estado.pack(side=tk.RIGHT)

        self.opts_frame = tk.Frame(self.srv_frame)
        self.opts_frame.pack(fill=tk.X, pady=(0, 8))

        self.chk_cmd = tk.Checkbutton(
            self.opts_frame, text="Consola CMD", variable=self.mostrar_cmd_var, 
            font=("Segoe UI", 8), bd=0, highlightthickness=0
        )
        self.chk_cmd.pack(side=tk.LEFT)

        self.chk_theme = tk.Checkbutton(
            self.opts_frame, text="Modo Oscuro", variable=self.modo_oscuro_var, 
            font=("Segoe UI", 8), bd=0, highlightthickness=0, command=self.aplicar_tema
        )
        self.chk_theme.pack(side=tk.RIGHT)

        self.btn_srv_grid = tk.Frame(self.srv_frame)
        self.btn_srv_grid.pack(fill=tk.X)

        self.btn_iniciar = tk.Button(
            self.btn_srv_grid, text="▶ Iniciar", bg="#22c55e", fg="white",
            font=("Segoe UI", 9, "bold"), relief=tk.FLAT, pady=6, command=self.iniciar_servidor,
            activebackground="#16a34a", activeforeground="white"
        )
        self.btn_iniciar.pack(side=tk.LEFT, fill=tk.X, expand=True, padx=(0, 4))

        self.btn_detener = tk.Button(
            self.btn_srv_grid, text="⏹ Detener", bg="#ef4444", fg="white",
            font=("Segoe UI", 9, "bold"), relief=tk.FLAT, pady=6, state=tk.DISABLED, command=self.detener_servidor,
            activebackground="#dc2626", activeforeground="white"
        )
        self.btn_detener.pack(side=tk.RIGHT, fill=tk.X, expand=True, padx=(4, 0))

        # 3. Accesos Rápidos
        self.nav_frame = tk.Frame(self.main_frame, padx=12, pady=10)
        self.nav_frame.pack(fill=tk.BOTH, expand=True)

        lbl_nav = tk.Label(self.nav_frame, text="🚀 Accesos Web", font=("Segoe UI", 9, "bold"))
        lbl_nav.pack(anchor=tk.W, pady=(0, 6))
        self.labels_texto.append(lbl_nav)

        self.btn_index = tk.Button(
            self.nav_frame, text="🗳️ Abrir Votación", font=("Segoe UI", 9, "bold"), 
            relief=tk.FLAT, pady=7, command=lambda: self.abrir_url("www/index.php")
        )
        self.btn_index.pack(fill=tk.X, pady=3)

        self.btn_panel = tk.Button(
            self.nav_frame, text="⚙️ Configuración / Panel", font=("Segoe UI", 9, "bold"), 
            relief=tk.FLAT, pady=7, command=lambda: self.abrir_url("admin/panel.php")
        )
        self.btn_panel.pack(fill=tk.X, pady=3)

        self.btn_resultados = tk.Button(
            self.nav_frame, text="📊 Conteo en Vivo", font=("Segoe UI", 9, "bold"), 
            relief=tk.FLAT, pady=7, command=lambda: self.abrir_url("admin/resultados.php")
        )
        self.btn_resultados.pack(fill=tk.X, pady=3)

    def iniciar_servidor(self):
        if not os.path.exists(self.php_exe):
            messagebox.showerror("Error", "Motor PHP no encontrado.")
            return

        try:
            cmd = [self.php_exe, "-S", f"0.0.0.0:{self.puerto}", "-t", self.base_dir]
            creation_flags = subprocess.CREATE_NEW_CONSOLE if self.mostrar_cmd_var.get() else (subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0)

            self.php_process = subprocess.Popen(cmd, cwd=self.base_dir, creationflags=creation_flags)

            card_bg = "#1e293b" if self.modo_oscuro_var.get() else "#ffffff"
            self.actualizar_estado_ui(card_bg)
            self.btn_iniciar.config(state=tk.DISABLED)
            self.btn_detener.config(state=tk.NORMAL)
        except Exception as e:
            messagebox.showerror("Error", f"Fallo al iniciar: {e}")

    def detener_servidor(self):
        if self.php_process:
            try:
                self.php_process.terminate()
                self.php_process.wait(timeout=2)
            except Exception:
                subprocess.call(["taskkill", "/F", "/T", "/PID", str(self.php_process.pid)], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
            self.php_process = None

        subprocess.call(["taskkill", "/F", "/IM", "php.exe"], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        
        card_bg = "#1e293b" if self.modo_oscuro_var.get() else "#ffffff"
        self.actualizar_estado_ui(card_bg)
        self.btn_iniciar.config(state=tk.NORMAL)
        self.btn_detener.config(state=tk.DISABLED)

    def abrir_url(self, ruta="www/index.php"):
        if not self.php_process or self.php_process.poll() is not None:
            messagebox.showwarning("Aviso", "Inicia el servidor PHP primero.")
            return
        webbrowser.open(f"http://localhost:{self.puerto}/{ruta.lstrip('/')}")

    def al_cerrar(self):
        if self.php_process:
            self.detener_servidor()
        self.root.destroy()

if __name__ == "__main__":
    root = tk.Tk()
    app = GestorEleccionesApp(root)
    root.mainloop()