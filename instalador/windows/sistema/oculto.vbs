' Ejecuta un script de PowerShell de esta carpeta SIN mostrar ventanas negras.
' Uso: wscript oculto.vbs iniciar.ps1 [argumentos]
Set sh = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")
carpeta = fso.GetParentFolderName(WScript.ScriptFullName)
args = ""
For i = 1 To WScript.Arguments.Count - 1
    args = args & " " & WScript.Arguments(i)
Next
sh.Run "powershell -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File """ & carpeta & "\" & WScript.Arguments(0) & """" & args, 0, False
