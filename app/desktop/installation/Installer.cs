using System;
using System.IO;
using System.IO.Compression;
using System.Diagnostics;
using System.Security.Cryptography;
using System.Text;
using System.Windows.Forms;
using System.Threading.Tasks;
using System.Collections.Generic;

class Installer : Form {
    const string PayloadSha256 = "__PAYLOAD_SHA256__";
    static readonly object LogLock=new object();
    static readonly string LogFile=Path.Combine(AppDomain.CurrentDomain.BaseDirectory,"Setup-"+Environment.MachineName+"-"+Process.GetCurrentProcess().Id+".log");
    static void WriteLog(string text){lock(LogLock){File.AppendAllText(LogFile,text+Environment.NewLine,Encoding.UTF8);}}
    TextBox destination=new TextBox(), address=new TextBox(), external=new TextBox(), pairing=new TextBox(), log=new TextBox();
    ComboBox mode=new ComboBox(); CheckBox demo=new CheckBox(); Button install=new Button();
    Installer() {
        Text="SAS SAN · Instalación de ventas, inventario y almacén"; Width=820; Height=670; StartPosition=FormStartPosition.CenterScreen;
        var panel=new TableLayoutPanel {Dock=DockStyle.Fill,ColumnCount=2,RowCount=10,Padding=new Padding(20)};
        panel.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute,215));panel.ColumnStyles.Add(new ColumnStyle(SizeType.Percent,100)); Controls.Add(panel);
        panel.Controls.Add(new Label {Text="Instalación independiente · Windows x64",AutoSize=true},0,0);panel.SetColumnSpan(panel.GetControlFromPosition(0,0),2);
        mode.DropDownStyle=ComboBoxStyle.DropDownList;mode.Items.AddRange(new object[]{"Central + Caja 1","Caja 2","Caja 3"});mode.SelectedIndex=0;
        destination.Text=Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),"SAS SAN","Central");
        address.Text="127.0.0.1";demo.Text="Demostración aislada (sin importar empresa)";demo.AutoSize=true;
        Add(panel,"Función de este equipo",mode,1);Add(panel,"Carpeta NUEVA",destination,2);Add(panel,"IP fija de la central",address,3);Add(panel,"Carpeta del disco externo/USB",external,4);Add(panel,"Conectar-cajas.json",pairing,5);Add(panel,"Entorno",demo,6);
        var choose=new Button {Text="Elegir carpeta externa",AutoSize=true}; choose.Click+=(s,e)=>{using(var d=new FolderBrowserDialog()){if(d.ShowDialog()==DialogResult.OK)external.Text=d.SelectedPath;}};
        var pair=new Button {Text="Elegir conexión de la central",AutoSize=true};pair.Click+=(s,e)=>{using(var d=new OpenFileDialog {Filter="Conexión SAS SAN|*.json"}){if(d.ShowDialog()==DialogResult.OK)pairing.Text=d.FileName;}};
        panel.Controls.Add(choose,0,7);panel.Controls.Add(pair,1,7);
        install.Text="Instalar"; install.AutoSize=true;panel.Controls.Add(install,0,8);
        panel.Controls.Add(new Label {Text="Central: mantenga Windows encendido y con sesión activa. No se reemplazan carpetas existentes. Para varias computadoras, indique la IP fija de la red local.",AutoSize=true},1,8);
        log.Multiline=true;log.ReadOnly=true;log.ScrollBars=ScrollBars.Vertical;log.Dock=DockStyle.Fill;panel.Controls.Add(log,0,9);panel.SetColumnSpan(log,2);panel.RowStyles.Clear();for(int i=0;i<9;i++)panel.RowStyles.Add(new RowStyle(SizeType.Absolute,i==8?64:38));panel.RowStyles.Add(new RowStyle(SizeType.Percent,100));
        mode.SelectedIndexChanged+=(s,e)=>{destination.Text=Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),"SAS SAN",mode.SelectedIndex==0?"Central":"Caja "+(mode.SelectedIndex+1));address.Enabled=external.Enabled=mode.SelectedIndex==0;pairing.Enabled=mode.SelectedIndex!=0;};
        install.Click+=async(s,e)=>{install.Enabled=false; try {var args=Options(); int code=await Task.Run(()=>Run(args,Write));Write(code==0?"Instalación terminada. Abra el acceso SAS SAN de la carpeta elegida.":"No se completó la instalación. Revise el mensaje anterior.");}catch(Exception ex){Write(ex.Message);}finally{install.Enabled=true;}};
    }
    static void Add(TableLayoutPanel p,string title,Control c,int row){p.Controls.Add(new Label {Text=title,AutoSize=true,Anchor=AnchorStyles.Left},0,row);c.Dock=DockStyle.Fill;p.Controls.Add(c,1,row);}
    void Write(string text){if(IsHandleCreated)BeginInvoke((Action)(()=>log.AppendText(text+Environment.NewLine)));}
    Dictionary<string,string> Options(){return new Dictionary<string,string>{{"destination",destination.Text},{"role",mode.SelectedIndex==0?"central":"terminal"},{"terminal",(mode.SelectedIndex+1).ToString()},{"address",address.Text},{"external",external.Text},{"connection",pairing.Text},{"demo",demo.Checked?"true":"false"}};}
    static string Quote(string value){if(value.IndexOfAny(new char[]{'"','\r','\n'})>=0)throw new Exception("Ruta o argumento no admitido.");return "\""+value.TrimEnd('\\')+"\"";}
    static int Run(Dictionary<string,string> options,Action<string> output){
        string baseDir=AppDomain.CurrentDomain.BaseDirectory,zip=Path.Combine(baseDir,"SAS-SAN-componentes.zip");
        using(var sha=SHA256.Create())using(var file=File.OpenRead(zip)){if(BitConverter.ToString(sha.ComputeHash(file)).Replace("-","").ToLowerInvariant()!=PayloadSha256)throw new Exception("Los componentes no coinciden con este instalador. Descargue el paquete completo.");}
        string work=Path.GetFullPath(options["destination"]);
        if(Directory.Exists(work) && Directory.GetFileSystemEntries(work).Length>0)throw new Exception("La carpeta contiene archivos. Seleccione una carpeta nueva; no se reemplazan instalaciones o datos.");
        long required=600L*1024*1024;
        using(var archive=ZipFile.OpenRead(zip)){foreach(var entry in archive.Entries){string name=entry.FullName.Replace('\\','/');if(options["role"]!="terminal"||name=="manifest.json"||name.StartsWith("terminal/")||name.StartsWith("tools/")||name.StartsWith("licenses/"))required+=entry.Length;}}
        if(new DriveInfo(Path.GetPathRoot(work)).AvailableFreeSpace<required)throw new Exception("Espacio insuficiente. Se requieren "+Math.Ceiling(required/1073741824.0)+" GB disponibles en el disco de destino.");
        Directory.CreateDirectory(work);
        File.WriteAllText(Path.Combine(work,".setup-staging"),Guid.NewGuid().ToString("N"));
        try {
            using(var archive=ZipFile.OpenRead(zip)){
                foreach(var entry in archive.Entries){
                    string name=entry.FullName.Replace('\\','/');
                    string full=Path.GetFullPath(Path.Combine(work,name));
                    if(!full.StartsWith(work+Path.DirectorySeparatorChar,StringComparison.OrdinalIgnoreCase))throw new Exception("Ruta no válida en el paquete.");
                    if(options["role"]=="terminal" && name!="manifest.json" && !name.StartsWith("terminal/") && !name.StartsWith("tools/") && !name.StartsWith("licenses/"))continue;
                    if(entry.Name.Length==0){Directory.CreateDirectory(full);continue;}
                    Directory.CreateDirectory(Path.GetDirectoryName(full));entry.ExtractToFile(full);
                }
            }
            string cmd="-NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File "+Quote(Path.Combine(work,"tools","install.ps1"))+" -Staged -Destination "+Quote(options["destination"])+" -Role "+options["role"]+" -Terminal "+options["terminal"];
            foreach(var mapping in new string[]{"address:ServerAddress","external:ExternalBackup","connection:ConnectionFile","https:HttpsPort","postgres:PostgresPort","fastcgi:FastcgiPort"}){var parts=mapping.Split(':');string value;if(options.TryGetValue(parts[0],out value)&&value.Length>0)cmd+=" -"+parts[1]+" "+Quote(value);}
            string flag;if(options.TryGetValue("demo",out flag)&&flag=="true")cmd+=" -Demonstration";
            var info=new ProcessStartInfo(Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.System),"WindowsPowerShell","v1.0","powershell.exe"),cmd){UseShellExecute=false,CreateNoWindow=true,RedirectStandardOutput=true,RedirectStandardError=true,StandardOutputEncoding=Encoding.UTF8,StandardErrorEncoding=Encoding.UTF8,WorkingDirectory=work};
            using(var process=new Process {StartInfo=info}){
                var stdoutClosed=new TaskCompletionSource<bool>();
                var stderrClosed=new TaskCompletionSource<bool>();
                process.OutputDataReceived+=(s,e)=>{if(e.Data==null)stdoutClosed.TrySetResult(true);else output(e.Data);};
                process.ErrorDataReceived+=(s,e)=>{if(e.Data==null)stderrClosed.TrySetResult(true);else output(e.Data);};
                process.Start();
                process.BeginOutputReadLine();
                process.BeginErrorReadLine();
                // The central supervisor may inherit a pipe handle and keep it open after setup has exited.
                while(!process.WaitForExit(1000)) { }
                Task.WaitAll(new Task[] {stdoutClosed.Task,stderrClosed.Task},2000);
                return process.ExitCode;
            }
        } finally { /* Installation data is never deleted, including after a partial failure. */ }
    }
    [STAThread] static int Main(string[] args){
        if(Array.IndexOf(args,"/silent")>=0){var opts=new Dictionary<string,string>{{"role","central"},{"terminal","1"},{"address","127.0.0.1"},{"demo","false"}};foreach(string arg in args){int eq=arg.IndexOf('=');if(arg.StartsWith("/")&&eq>1)opts[arg.Substring(1,eq-1)]=arg.Substring(eq+1);if(arg=="/demo")opts["demo"]="true";}try{return Run(opts,WriteLog);}catch(Exception e){WriteLog(e.Message);return 1;}}
        Application.EnableVisualStyles();Application.Run(new Installer());return 0;
    }
}
